<?php

namespace App\Http\Controllers;

use App\Http\Requests\StorePaymentRequest;
use App\Models\AuditLog;
use App\Models\Invoice;
use App\Models\Payment;
use App\Models\Tenancy;
use App\Services\InvoiceService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;

class PaymentController extends Controller
{
    public function __construct(
        protected InvoiceService $invoiceService
    ) {}

    /**
     * Modul 3: Store Payment menggunakan Form Request
     */
    public function store(StorePaymentRequest $request): RedirectResponse
    {
        $validated = $request->validated();
        $tenancy = Tenancy::with('room.property')->findOrFail($validated['tenancy_id']);

        Gate::authorize('update', $tenancy);
        abort_unless(
            $request->user()->isOwner() || ($request->user()->isStaff() && $validated['method'] === 'cash'),
            403,
        );

        if (isset($validated['invoice_id'])) {
            abort_unless(
                (int) Invoice::whereKey($validated['invoice_id'])->value('tenancy_id') === (int) $tenancy->id,
                404,
            );
        }

        $amount = (int) $validated['amount'];
        $paidAt = $validated['paid_at'];

        // Edge case 6: Check possible duplicate within 10 minutes
        $possibleDuplicate = Payment::where('tenancy_id', $tenancy->id)
            ->where('amount', $amount)
            ->where('paid_at', $paidAt)
            ->where('created_at', '>=', now()->subMinutes(10))
            ->whereNull('deleted_at')
            ->exists();

        if ($possibleDuplicate && !$request->boolean('confirm_duplicate')) {
            return back()->with('duplicate_warning', [
                'message' => 'Pembayaran dengan nominal dan tanggal yang sama sudah dicatat kurang dari 10 menit lalu untuk hunian ini. Pastikan bukan pencatatan ganda.',
                'payload' => $request->all(),
            ]);
        }

        $payment = $this->invoiceService->recordPayment($tenancy, [
            'amount' => $amount,
            'paid_at' => $paidAt,
            'method' => $validated['method'],
            'reference_note' => $validated['reference_note'] ?? null,
            'status' => $validated['status'],
            'invoice_id' => $validated['invoice_id'] ?? null,
        ]);

        $targetInvoiceId = $validated['invoice_id'] ?? null;
        $redirectUrl = $targetInvoiceId
            ? route('invoices.show', $targetInvoiceId)
            : route('dashboard');

        return redirect($redirectUrl)->with('toast_success', 'Pembayaran dicatat.');
    }

    public function confirm(Request $request, Payment $payment): RedirectResponse
    {
        $payment->load('tenancy.room.property');
        Gate::authorize('update', $payment->tenancy);

        $user = $request->user();
        abort_unless(
            $user->isOwner()
                || ($user->isStaff()
                    && (
                        ($payment->method === 'cash' && (int) $payment->recorded_by_user_id === (int) $user->id)
                        || ($payment->source === 'resident' && $payment->proofs()->exists())
                    )),
            403,
        );

        DB::transaction(function () use ($payment, $user): void {
            $lockedPayment = Payment::query()->lockForUpdate()->findOrFail($payment->id);
            if ($lockedPayment->status !== 'pending') {
                return;
            }

            $lockedPayment->update([
                'status' => 'confirmed',
                'confirmed_by_user_id' => $user->id,
                'confirmed_at' => now(),
            ]);

            $this->invoiceService->allocatePayment(
                $lockedPayment,
                $lockedPayment->target_invoice_id,
            );

            AuditLog::create([
                'user_id' => $user->id,
                'entity_type' => 'Payment',
                'entity_id' => $lockedPayment->id,
                'action' => 'confirm',
                'new_values' => [
                    'status' => 'confirmed',
                    'confirmed_by_user_id' => $user->id,
                ],
            ]);
        });

        return back()->with('toast_success', 'Pembayaran dikonfirmasi.');
    }

    public function cancel(Request $request, Payment $payment): RedirectResponse
    {
        Gate::authorize('update', $payment->tenancy);

        $request->validate([
            'cancel_reason' => ['required', 'string', 'max:255'],
        ], [
            'cancel_reason.required' => 'Alasan pembatalan pembayaran wajib diisi.',
        ]);

        DB::transaction(function () use ($payment, $request) {
            $oldValues = $payment->toArray();

            $affectedInvoices = [];
            foreach ($payment->allocations as $allocation) {
                $affectedInvoices[] = $allocation->invoice;
                $allocation->delete();
            }

            $payment->status = 'cancelled';
            $payment->save();
            $payment->delete();

            foreach ($affectedInvoices as $inv) {
                $inv->refreshStatus();
            }

            AuditLog::create([
                'user_id' => Auth::id(),
                'entity_type' => 'Payment',
                'entity_id' => $payment->id,
                'action' => 'cancel',
                'old_values' => $oldValues,
                'new_values' => [
                    'cancel_reason' => $request->input('cancel_reason'),
                    'status' => 'cancelled',
                ],
            ]);
        });

        return back()->with('toast_success', 'Pembayaran berhasil dibatalkan.');
    }
}
