<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use App\Models\Invoice;
use App\Models\InvoiceItem;
use App\Models\Payment;
use App\Services\InvoiceService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class InvoiceController extends Controller
{
    public function __construct(
        protected InvoiceService $invoiceService
    ) {}

    public function show(Invoice $invoice): View
    {
        Gate::authorize('view', $invoice);

        $invoice->load([
            'tenancy.tenant',
            'tenancy.room.property.penaltyRule',
            'items',
            'paymentAllocations.payment.recordedBy',
            'paymentAllocations.payment.confirmedBy',
            'paymentAllocations.payment.proofs',
            'tenancy.payments' => fn ($query) => $query->where('status', 'pending')
                ->where(function ($payments) use ($invoice): void {
                    $payments->whereNull('target_invoice_id')
                        ->orWhere('target_invoice_id', $invoice->id);
                })
                ->with(['recordedBy', 'proofs'])
                ->latest(),
            'reminderLogs' => fn ($q) => $q->latest(),
        ]);

        $recentPaymentWarning = $invoice->tenancy->payments()
            ->where('created_at', '>=', now()->subMinutes(10))
            ->exists();

        return view('invoices.show', [
            'invoice' => $invoice,
            'recentPaymentWarning' => $recentPaymentWarning,
        ]);
    }

    public function removeItem(Invoice $invoice, InvoiceItem $item): RedirectResponse
    {
        Gate::authorize('update', $invoice);

        if ($item->invoice_id !== $invoice->id) {
            abort(403);
        }

        if ($item->type === 'rent') {
            return back()->withErrors(['item' => 'Item sewa pokok tidak dapat dihapus.']);
        }

        $item->delete();
        $invoice->recalculateTotal();

        return back()->with('toast_success', 'Item biaya berhasil dihapus.');
    }

    public function waivePenalty(Request $request, Invoice $invoice, InvoiceItem $item): RedirectResponse
    {
        Gate::authorize('update', $invoice);

        if ($item->invoice_id !== $invoice->id || $item->type !== 'penalty') {
            abort(403);
        }

        $request->validate([
            'waived_amount' => ['required', 'integer', 'min:1', 'max:' . $item->amount],
            'waive_reason' => ['required', 'string', 'max:255'],
        ], [
            'waived_amount.required' => 'Nominal pembebasan denda wajib diisi.',
            'waived_amount.max' => 'Nominal pembebasan tidak boleh melebihi total denda.',
            'waive_reason.required' => 'Alasan pembebasan denda wajib diisi.',
        ]);

        $item->waived_amount = (int) $request->input('waived_amount');
        $item->waive_reason = $request->input('waive_reason');
        $item->save();

        $invoice->recalculateTotal();

        AuditLog::create([
            'user_id' => Auth::id(),
            'entity_type' => 'InvoiceItem',
            'entity_id' => $item->id,
            'action' => 'waive_penalty',
            'new_values' => [
                'waived_amount' => $item->waived_amount,
                'waive_reason' => $item->waive_reason,
            ],
        ]);

        return back()->with('toast_success', 'Denda keterlambatan berhasil dibebaskan.');
    }

    public function voidInvoice(Request $request, Invoice $invoice): RedirectResponse
    {
        Gate::authorize('update', $invoice);

        if ($invoice->paidAmount() > 0) {
            return back()->withErrors([
                'void' => 'Tagihan ini sudah punya pembayaran terkonfirmasi. Batalkan pembayaran dulu atau tambahkan item penyesuaian.',
            ]);
        }

        $request->validate([
            'void_reason' => ['required', 'string', 'max:255'],
        ], [
            'void_reason.required' => 'Alasan pembatalan tagihan wajib diisi.',
        ]);

        $invoice->voided_at = now();
        $invoice->void_reason = $request->input('void_reason');
        $invoice->status = 'void';
        $invoice->save();

        AuditLog::create([
            'user_id' => Auth::id(),
            'entity_type' => 'Invoice',
            'entity_id' => $invoice->id,
            'action' => 'void',
            'new_values' => [
                'void_reason' => $invoice->void_reason,
                'voided_at' => $invoice->voided_at,
            ],
        ]);

        return back()->with('toast_success', 'Tagihan berhasil dibatalkan.');
    }

    public function sendWhatsApp(Invoice $invoice, string $type): RedirectResponse
    {
        Gate::authorize('view', $invoice);
        abort_unless(in_array($type, ['new_invoice', 'due_reminder', 'overdue_reminder'], true), 404);

        $waUrl = $this->invoiceService->buildWhatsAppUrl($invoice, $type);
        return redirect()->away($waUrl);
    }

    public function sendPaymentConfirmation(Invoice $invoice, Payment $payment): RedirectResponse
    {
        Gate::authorize('view', $invoice);
        abort_unless((int) $payment->tenancy_id === (int) $invoice->tenancy_id, 404);
        abort_unless($payment->status === 'confirmed', 404);
        abort_unless($payment->allocations()->where('invoice_id', $invoice->id)->exists(), 404);

        return redirect()->away($this->invoiceService->buildPaymentConfirmationWhatsAppUrl($invoice, $payment));
    }
}
