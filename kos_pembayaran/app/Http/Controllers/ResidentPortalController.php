<?php

namespace App\Http\Controllers;

use App\Models\Payment;
use App\Models\PaymentProof;
use App\Models\ResidentReport;
use App\Models\Tenancy;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpFoundation\Response as SymfonyResponse;
use Throwable;

class ResidentPortalController extends Controller
{
    public function showDashboard(Request $request): Response
    {
        return $this->showResidentSection($request, 'dashboard');
    }

    public function showSection(Request $request, string $section): Response
    {
        abort_unless(\in_array($section, ['tagihan', 'pembayaran', 'laporan', 'profil'], true), 404);

        return $this->showResidentSection($request, $section);
    }

    private function showResidentSection(Request $request, string $activeSection): Response
    {
        $resident = $request->user();
        abort_unless($resident instanceof User && $resident->isResident(), 403);

        $tenancy = $resident->activeTenancy()
            ->with(['tenant', 'room.property'])
            ->first();

        if (! $tenancy) {
            return response()->view('resident.dashboard', [
                'resident' => $resident,
                'activeSection' => $activeSection,
            ])
                ->header('Cache-Control', 'no-store, private')
                ->header('Referrer-Policy', 'no-referrer')
                ->header('X-Robots-Tag', 'noindex, nofollow');
        }

        return $this->renderPortal($tenancy, route('resident.account.proofs.store'), $activeSection);
    }

    public function uploadAccountProof(Request $request): RedirectResponse
    {
        $resident = $request->user();
        abort_unless($resident instanceof User && $resident->isResident(), 403);

        $tenancy = $resident->activeTenancy()->first();
        abort_unless($tenancy, 403, 'Akun ini belum terhubung ke hunian aktif.');

        return $this->storeProof($request, $tenancy, route('resident.section', ['section' => 'pembayaran']));
    }

    public function storeReport(Request $request): RedirectResponse
    {
        $resident = $request->user();
        abort_unless($resident instanceof User && $resident->isResident(), 403);

        $tenancy = $resident->activeTenancy()->first();
        abort_unless($tenancy, 403, 'Akun ini belum terhubung ke hunian aktif.');

        $validated = $request->validate([
            'subject' => ['required', 'string', 'max:150'],
            'message' => ['required', 'string', 'max:5000'],
        ], [
            'subject.required' => 'Judul laporan wajib diisi.',
            'subject.max' => 'Judul laporan maksimal 150 karakter.',
            'message.required' => 'Isi laporan wajib diisi.',
            'message.max' => 'Isi laporan maksimal 5.000 karakter.',
        ]);

        ResidentReport::create([
            'tenancy_id' => $tenancy->id,
            'resident_user_id' => $resident->id,
            'subject' => $validated['subject'],
            'message' => $validated['message'],
        ]);

        return back()->with('toast_success', 'Laporan berhasil dikirim kepada pemilik kos.');
    }

    public function updateProfile(Request $request): RedirectResponse
    {
        $resident = $request->user();
        abort_unless($resident instanceof User && $resident->isResident(), 403);

        $email = $request->input('email');
        if (is_string($email)) {
            $request->merge(['email' => Str::lower(trim($email))]);
        }

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'lowercase', 'email', 'regex:/^[^@\s]+@[^@\s]+\.[a-zA-Z]{2,}$/', 'max:255', Rule::unique('users', 'email')->ignore($resident->id)],
            'whatsapp_number' => ['required', 'string', 'max:30'],
            'password' => ['nullable', 'string', 'min:8', 'confirmed'],
        ], [
            'name.required' => 'Nama lengkap wajib diisi.',
            'email.required' => 'Email wajib diisi.',
            'email.email' => 'Masukkan alamat email yang valid.',
            'email.regex' => 'Email harus menyertakan domain yang valid (contoh: nama@gmail.com atau nama@domain.id).',
            'email.unique' => 'Email ini sudah digunakan akun lain.',
            'whatsapp_number.required' => 'Nomor WhatsApp wajib diisi.',
            'password.min' => 'Kata sandi baru minimal :min karakter.',
            'password.confirmed' => 'Konfirmasi kata sandi tidak cocok.',
        ]);

        $digits = preg_replace('/\D+/', '', $validated['whatsapp_number']) ?? '';
        if (str_starts_with($digits, '0')) {
            $digits = '62'.substr($digits, 1);
        } elseif ($digits !== '' && ! str_starts_with($digits, '62')) {
            $digits = '62'.$digits;
        }
        if ($digits === '' || strlen($digits) < 9) {
            throw ValidationException::withMessages([
                'whatsapp_number' => 'Masukkan nomor WhatsApp yang valid (minimal 9 digit).',
            ]);
        }
        $normalizedWhatsapp = '+'.$digits;

        DB::transaction(function () use ($resident, $validated, $normalizedWhatsapp): void {
            $userAttributes = [
                'name' => $validated['name'],
                'email' => $validated['email'],
            ];

            if (Schema::hasColumn('users', 'whatsapp_number')) {
                $userAttributes['whatsapp_number'] = $normalizedWhatsapp;
            }

            if (! empty($validated['password'])) {
                $userAttributes['password'] = Hash::make($validated['password']);
            }

            $resident->update($userAttributes);

            // Sync with linked Tenant records so Owner views always stay up to date
            $resident->tenancies()
                ->with('tenant')
                ->get()
                ->each(function (Tenancy $tenancy) use ($validated, $normalizedWhatsapp): void {
                    if ($tenancy->tenant) {
                        $tenancy->tenant->update([
                            'name' => $validated['name'],
                            'whatsapp_number' => $normalizedWhatsapp,
                        ]);
                    }
                });
        });

        return back()->with('toast_success', 'Profil berhasil diperbarui dan disinkronkan dengan data hunian.');
    }

    private function renderPortal(Tenancy $tenancy, string $proofAction, string $activeSection): Response
    {
        $tenancy->load([
            'tenant',
            'room.property',
            'residentReports' => fn ($query) => $query->latest(),
            'payments' => fn ($query) => $query
                ->whereIn('status', ['pending', 'confirmed'])
                ->with('recordedBy')
                ->latest('paid_at')
                ->latest('id'),
            'invoices' => fn ($query) => $query->where('status', '!=', 'void')
                ->where('period', '<=', now()->format('Y-m'))
                ->with([
                    'items',
                    'paymentAllocations.payment' => fn ($payments) => $payments->where('status', 'confirmed'),
                ])
                ->orderByDesc('period'),
        ]);

        return response()->view('resident.portal', [
            'tenancy' => $tenancy,
            'invoices' => $tenancy->invoices,
            'payments' => $tenancy->payments,
            'reports' => $tenancy->residentReports,
            'proofAction' => $proofAction,
            'activeSection' => $activeSection,
        ])
            ->header('Cache-Control', 'no-store, private')
            ->header('Referrer-Policy', 'no-referrer')
            ->header('X-Robots-Tag', 'noindex, nofollow');
    }

    private function storeProof(Request $request, Tenancy $tenancy, string $redirectTo): RedirectResponse
    {
        $validated = $request->validate([
            'invoice_id' => ['required', 'integer', 'exists:invoices,id'],
            'amount' => ['required', 'integer', 'min:1000'],
            'paid_at' => ['required', 'date', 'before_or_equal:today'],
            'reference_note' => ['nullable', 'string', 'max:255'],
            'proofs' => ['required', 'array', 'min:1', 'max:3'],
            'proofs.*' => ['required', 'image', 'mimes:jpg,jpeg,png', 'max:5120'],
        ], [
            'amount.required' => 'Isi nominal pembayaran.',
            'paid_at.before_or_equal' => 'Tanggal pembayaran tidak boleh melewati hari ini.',
            'proofs.required' => 'Pilih setidaknya satu foto bukti transfer.',
            'proofs.max' => 'Maksimal 3 foto per pembayaran.',
            'proofs.*.mimes' => 'Foto harus berformat JPG atau PNG.',
            'proofs.*.max' => 'Ukuran setiap foto maksimal 5 MB.',
        ]);

        if (! $tenancy->invoices()
            ->where('period', '<=', now()->format('Y-m'))
            ->whereIn('status', ['unpaid', 'partial', 'overdue'])
            ->exists()) {
            throw ValidationException::withMessages([
                'amount' => 'Tagihan ini sudah lunas. Tidak perlu mengunggah bukti.',
            ]);
        }
        $targetInvoice = $tenancy->invoices()
            ->whereKey($validated['invoice_id'])
            ->where('period', '<=', now()->format('Y-m'))
            ->whereIn('status', ['unpaid', 'partial', 'overdue'])
            ->first();
        if (! $targetInvoice) {
            throw ValidationException::withMessages([
                'invoice_id' => 'Pilih tagihan aktif yang masih memiliki sisa pembayaran.',
            ]);
        }

        $possibleDuplicate = $tenancy->payments()
            ->where('amount', $validated['amount'])
            ->whereDate('paid_at', $validated['paid_at'])
            ->where('created_at', '>=', now()->subMinutes(10))
            ->exists();

        if ($possibleDuplicate && ! $request->boolean('confirm_duplicate')) {
            throw ValidationException::withMessages([
                'amount' => 'Pembayaran dengan nominal dan tanggal yang sama baru saja dicatat. Pastikan bukan pencatatan ganda, lalu kirim kembali.',
            ]);
        }

        $storedPaths = [];
        $hasFileDataColumn = Schema::hasColumn('payment_proofs', 'file_data');

        try {
            DB::transaction(function () use ($validated, $tenancy, &$storedPaths, $hasFileDataColumn): void {
                $payment = Payment::create([
                    'tenancy_id' => $tenancy->id,
                    'target_invoice_id' => $validated['invoice_id'],
                    'paid_at' => $validated['paid_at'],
                    'amount' => (int) $validated['amount'],
                    'method' => 'transfer',
                    'status' => 'pending',
                    'source' => 'resident',
                    'reference_note' => $validated['reference_note'] ?? null,
                ]);

                foreach ($validated['proofs'] as $proofFile) {
                    $mimeType = $proofFile->getMimeType() ?? 'application/octet-stream';
                    $rawBytes = @file_get_contents($proofFile->getRealPath());
                    $base64Data = $rawBytes !== false ? base64_encode($rawBytes) : null;

                    $path = false;
                    try {
                        $path = $proofFile->store('payment-proofs', 'local');
                    } catch (Throwable) {
                        $path = false;
                    }

                    if ($path !== false) {
                        $storedPaths[] = $path;
                    } elseif ($hasFileDataColumn && $base64Data !== null) {
                        $path = 'db:payment-proofs/'.Str::uuid().'.'.$this->extensionForMimeType($mimeType);
                    } else {
                        throw new \RuntimeException('Bukti pembayaran gagal disimpan ke penyimpanan.');
                    }

                    $proofAttributes = [
                        'file_path' => $path,
                        'mime_type' => $mimeType,
                    ];

                    if ($hasFileDataColumn && $base64Data !== null) {
                        $proofAttributes['file_data'] = $base64Data;
                    }

                    $payment->proofs()->create($proofAttributes);
                }
            });
        } catch (Throwable $exception) {
            foreach ($storedPaths as $path) {
                try {
                    Storage::disk('local')->delete($path);
                } catch (Throwable) {
                    // Ignore cleanup failure on read-only serverless filesystems.
                }
            }

            throw $exception;
        }

        return redirect($redirectTo)
            ->with('toast_success', 'Bukti diunggah. Menunggu konfirmasi pemilik atau petugas.')
            ->with('payment_submitted', [
                'amount' => (int) $validated['amount'],
                'paid_at' => $validated['paid_at'],
                'period' => \App\Services\InvoiceService::formatIndonesianPeriod($targetInvoice->period),
            ]);
    }

    public function showProof(Payment $payment, PaymentProof $proof): SymfonyResponse
    {
        abort_unless((int) $proof->payment_id === (int) $payment->id, 404);
        $payment->load('tenancy.room.property');
        Gate::authorize('view', $payment->tenancy);

        $filename = 'bukti-pembayaran-'.$payment->id.'-'.$proof->id.'.'.$this->extensionForMimeType($proof->mime_type);

        if (! empty($proof->file_data)) {
            $binary = base64_decode($proof->file_data, true);
            if ($binary !== false) {
                return response($binary, 200, [
                    'Content-Type' => $proof->mime_type,
                    'Content-Disposition' => 'inline; filename="'.$filename.'"',
                    'X-Content-Type-Options' => 'nosniff',
                ]);
            }
        }

        return Storage::disk('local')->download(
            $proof->file_path,
            $filename,
            ['X-Content-Type-Options' => 'nosniff'],
        );
    }

    private function extensionForMimeType(string $mimeType): string
    {
        return match ($mimeType) {
            'image/png' => 'png',
            default => 'jpg',
        };
    }
}
