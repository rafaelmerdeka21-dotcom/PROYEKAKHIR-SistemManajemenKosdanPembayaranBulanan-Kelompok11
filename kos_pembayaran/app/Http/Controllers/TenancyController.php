<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreCheckInRequest;
use App\Models\AuditLog;
use App\Models\Deposit;
use App\Models\Room;
use App\Models\Tenancy;
use App\Models\Tenant;
use App\Models\User;
use App\Services\InvoiceService;
use Carbon\Carbon;
use Illuminate\Database\Query\Builder as QueryBuilder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class TenancyController extends Controller
{
    public function __construct(
        protected InvoiceService $invoiceService
    ) {}

    public function show(Tenancy $tenancy): View
    {
        Gate::authorize('view', $tenancy);

        $tenancy->load([
            'tenant',
            'residentAccount',
            'room.property',
            'deposits' => fn ($q) => $q->latest(),
            'invoices' => fn ($q) => $q->with(['items', 'paymentAllocations.payment'])->orderBy('due_date', 'desc'),
        ]);

        $availableRooms = Room::where('property_id', $tenancy->room->property_id)
            ->where('status', 'empty')
            ->where('is_active', true)
            ->get();

        $activeDeposit = $tenancy->deposits->first();

        return view('tenancies.show', [
            'tenancy' => $tenancy,
            'activeDeposit' => $activeDeposit,
            'availableRooms' => $availableRooms,
        ]);
    }

    public function linkResidentAccount(Request $request, Tenancy $tenancy): RedirectResponse
    {
        Gate::authorize('update', $tenancy);

        $residentEmail = $request->input('resident_email');
        if (is_string($residentEmail)) {
            $request->merge(['resident_email' => Str::lower(trim($residentEmail))]);
        }

        $validated = $request->validate([
            'resident_email' => [
                'required',
                'email',
                'max:255',
                Rule::exists('users', 'email')->where(
                    fn (QueryBuilder $query) => $query
                        ->where('role', 'resident')
                        ->where('status', 'active'),
                ),
            ],
        ], [
            'resident_email.required' => 'Email akun penghuni wajib diisi.',
            'resident_email.exists' => 'Email harus milik akun Penghuni yang aktif dan sudah terdaftar.',
        ]);

        DB::transaction(function () use ($validated, $tenancy): void {
            $lockedTenancy = Tenancy::query()->lockForUpdate()->findOrFail($tenancy->id);

            if ($lockedTenancy->status !== 'active' || $lockedTenancy->end_date !== null) {
                throw ValidationException::withMessages([
                    'resident_email' => 'Akun hanya dapat ditautkan ke hunian yang masih aktif.',
                ]);
            }

            $residentAccount = User::query()
                ->where('email', $validated['resident_email'])
                ->where('role', 'resident')
                ->where('status', 'active')
                ->lockForUpdate()
                ->firstOrFail();

            $alreadyLinkedElsewhere = $residentAccount->activeTenancy()
                ->where('id', '!=', $lockedTenancy->id)
                ->exists();

            if ($alreadyLinkedElsewhere) {
                throw ValidationException::withMessages([
                    'resident_email' => 'Akun Penghuni sudah tertaut ke hunian aktif lain.',
                ]);
            }

            if ($lockedTenancy->resident_user_id !== null
                && (int) $lockedTenancy->resident_user_id !== (int) $residentAccount->id) {
                throw ValidationException::withMessages([
                    'resident_email' => 'Hunian ini sudah tertaut ke akun Penghuni lain.',
                ]);
            }

            $lockedTenancy->resident_user_id = $residentAccount->id;
            $lockedTenancy->save();

            AuditLog::create([
                'user_id' => Auth::id(),
                'entity_type' => 'Tenancy',
                'entity_id' => $lockedTenancy->id,
                'action' => 'link_resident_account',
                'new_values' => ['resident_user_id' => $residentAccount->id],
            ]);
        });

        return back()->with('toast_success', 'Akun Penghuni berhasil ditautkan ke hunian.');
    }

    public function createCheckIn(Room $room): View|RedirectResponse
    {
        Gate::authorize('update', $room);

        if ($room->status !== 'empty' || $room->activeTenancy()->exists()) {
            return redirect()->route('rooms.index')
                ->withErrors(['room' => "Kamar {$room->number} masih ditempati. Akhiri hunian lama atau pilih kamar kosong."]);
        }

        if (! isset(Room::TYPE_OPTIONS[$room->room_type])) {
            return redirect()->route('rooms.index')
                ->withErrors(['room' => "Tentukan tipe kamar {$room->number} sebelum mencatat penghuni masuk."]);
        }

        $registeredResidents = User::query()
            ->where('role', 'resident')
            ->where('status', 'active')
            ->whereDoesntHave('activeTenancy')
            ->orderBy('name')
            ->get(['id', 'name', 'email', 'whatsapp_number']);

        return view('tenancies.create_checkin', [
            'room' => $room,
            'property' => $room->property,
            'registeredResidents' => $registeredResidents,
        ]);
    }

    /**
     * Modul 3: Store Check-in menggunakan Form Request
     */
    public function storeCheckIn(StoreCheckInRequest $request, Room $room): RedirectResponse
    {
        Gate::authorize('update', $room);

        if ($room->status !== 'empty' || $room->activeTenancy()->exists()) {
            return back()->withErrors(['room' => "Kamar {$room->number} masih ditempati. Akhiri hunian lama atau pilih kamar kosong."]);
        }

        if (! isset(Room::TYPE_OPTIONS[$room->room_type])) {
            return back()
                ->withErrors(['room' => "Tentukan tipe kamar {$room->number} sebelum mencatat penghuni masuk."])
                ->withInput();
        }

        $validated = $request->validated();

        $tenancy = DB::transaction(function () use ($validated, $room) {
            $residentAccount = User::query()
                ->where('email', $validated['resident_email'])
                ->where('role', 'resident')
                ->where('status', 'active')
                ->lockForUpdate()
                ->firstOrFail();

            if ($residentAccount->activeTenancy()->exists()) {
                throw ValidationException::withMessages([
                    'resident_email' => 'Akun Penghuni sudah tertaut ke hunian aktif lain.',
                ]);
            }

            $cleanPhone = Tenant::normalizeWhatsapp($validated['whatsapp_number']);

            $tenant = Tenant::create([
                'name' => $residentAccount->name,
                'whatsapp_number' => $cleanPhone,
            ]);

            $startDate = Carbon::parse($validated['start_date']);
            $dueDay = (int) $startDate->day;

            $tenancy = Tenancy::create([
                'room_id' => $room->id,
                'tenant_id' => $tenant->id,
                'resident_user_id' => $residentAccount->id,
                'start_date' => $startDate->format('Y-m-d'),
                'rent_amount' => Room::priceForType($room->room_type),
                'due_day' => $dueDay,
                'deposit_amount' => (int) $validated['deposit_amount'],
                'credit_balance' => 0,
                'status' => 'active',
            ]);

            if ($tenancy->deposit_amount > 0) {
                Deposit::create([
                    'tenancy_id' => $tenancy->id,
                    'amount' => $tenancy->deposit_amount,
                    'received_at' => $startDate->format('Y-m-d'),
                    'status' => 'held',
                ]);
            }

            $room->status = 'occupied';
            $room->save();

            $initialPeriod = $startDate->format('Y-m');
            $this->invoiceService->generateForTenancy($tenancy, $initialPeriod);

            AuditLog::create([
                'user_id' => Auth::id(),
                'entity_type' => 'Tenancy',
                'entity_id' => $tenancy->id,
                'action' => 'check_in',
                'new_values' => $tenancy->toArray(),
            ]);

            return $tenancy;
        });

        return redirect()->route('tenancies.show', $tenancy->id)
            ->with('toast_success', 'Penghuni baru berhasil dicatat masuk.');
    }

    public function checkOut(Request $request, Tenancy $tenancy): RedirectResponse
    {
        Gate::authorize('update', $tenancy);

        if ($tenancy->status !== 'active') {
            return back()->withErrors(['end_date' => 'Hunian ini sudah berakhir.']);
        }

        $request->validate([
            'end_date' => [
                'required',
                'date',
                'after_or_equal:'.$tenancy->start_date->format('Y-m-d'),
            ],
        ], [
            'end_date.required' => 'Tanggal keluar wajib diisi.',
            'end_date.after_or_equal' => 'Tanggal keluar tidak boleh sebelum tanggal masuk.',
        ]);

        DB::transaction(function () use ($request, $tenancy) {
            $tenancy->end_date = $request->input('end_date');
            $tenancy->status = 'ended';
            $tenancy->save();

            $room = $tenancy->room;
            $room->status = 'empty';
            $room->save();

            AuditLog::create([
                'user_id' => Auth::id(),
                'entity_type' => 'Tenancy',
                'entity_id' => $tenancy->id,
                'action' => 'check_out',
                'new_values' => [
                    'end_date' => $tenancy->end_date,
                    'status' => 'ended',
                ],
            ]);
        });

        return redirect()->route('tenancies.show', $tenancy->id)
            ->with('toast_info', 'Hunian telah diakhiri. Mohon selesaikan penyelesaian deposit dan cek sisa tagihan bila ada.');
    }

    public function moveRoom(Request $request, Tenancy $tenancy): RedirectResponse
    {
        Gate::authorize('update', $tenancy);

        if ($tenancy->status !== 'active') {
            return back()->withErrors(['new_room_id' => 'Hunian yang sudah berakhir tidak dapat dipindahkan.']);
        }

        $request->validate([
            'new_room_id' => [
                'required',
                Rule::exists('rooms', 'id')->where(
                    fn (QueryBuilder $query) => $query
                        ->where('property_id', $tenancy->room->property_id)
                        ->where('status', 'empty')
                        ->where('is_active', true)
                        ->whereNull('deleted_at')
                ),
            ],
        ], [
            'new_room_id.required' => 'Kamar tujuan wajib dipilih.',
            'new_room_id.exists' => 'Pilih kamar kosong yang aktif pada kos yang sama.',
        ]);

        $newRoom = Room::findOrFail($request->input('new_room_id'));
        if ($newRoom->status !== 'empty' || $newRoom->activeTenancy()->exists()) {
            return back()->withErrors(['new_room_id' => 'Kamar tujuan sudah terisi.']);
        }

        DB::transaction(function () use ($tenancy, $newRoom) {
            $oldRoom = $tenancy->room;
            $oldRentAmount = (int) $tenancy->rent_amount;
            $oldRoom->status = 'empty';
            $oldRoom->save();

            $tenancy->room_id = $newRoom->id;
            $tenancy->rent_amount = (int) $newRoom->default_rent;
            $tenancy->save();

            $newRoom->status = 'occupied';
            $newRoom->save();

            AuditLog::create([
                'user_id' => Auth::id(),
                'entity_type' => 'Tenancy',
                'entity_id' => $tenancy->id,
                'action' => 'move_room',
                'new_values' => [
                    'from_room_id' => $oldRoom->id,
                    'to_room_id' => $newRoom->id,
                    'from_rent_amount' => $oldRentAmount,
                    'to_rent_amount' => (int) $newRoom->default_rent,
                ],
            ]);
        });

        return back()->with('toast_success', 'Penghuni berhasil dipindahkan ke kamar '.$newRoom->number.'.');
    }

    public function settleDeposit(Request $request, Tenancy $tenancy): RedirectResponse
    {
        Gate::authorize('update', $tenancy);

        $request->validate([
            'status' => ['required', 'in:refunded,deducted'],
            'deducted_amount' => [
                'nullable',
                'integer',
                'min:0',
                'max:'.($tenancy->deposits()->where('status', 'held')->value('amount') ?? 0),
            ],
            'settlement_note' => ['required_if:status,deducted', 'nullable', 'string', 'max:255'],
        ], [
            'status.required' => 'Pilih status penyelesaian deposit.',
            'status.in' => 'Status penyelesaian deposit tidak valid.',
            'deducted_amount.integer' => 'Nominal potongan harus berupa angka bulat.',
            'deducted_amount.min' => 'Nominal potongan tidak boleh kurang dari Rp0.',
            'deducted_amount.max' => 'Nominal potongan tidak boleh melebihi deposit yang ditahan.',
            'settlement_note.required_if' => 'Catatan alasan potongan wajib diisi.',
            'settlement_note.max' => 'Catatan alasan potongan maksimal 255 karakter.',
        ]);

        $deposit = $tenancy->deposits()->where('status', 'held')->first();
        if (! $deposit) {
            return back()->withErrors(['deposit' => 'Tidak ada deposit yang berstatus ditahan untuk hunian ini.']);
        }

        $deductedAmount = (int) $request->input('deducted_amount', 0);
        $status = $request->input('status');

        if ($status === 'deducted' && $deductedAmount <= 0) {
            return back()
                ->withErrors(['deducted_amount' => 'Nominal potongan wajib lebih dari Rp0 jika deposit dipotong.'])
                ->withInput();
        }

        $deposit->status = $status;
        $deposit->deducted_amount = $deductedAmount;
        $deposit->settlement_note = $request->input('settlement_note');
        $deposit->settled_at = now();
        $deposit->save();

        return back()->with('toast_success', 'Penyelesaian deposit berhasil disimpan.');
    }
}
