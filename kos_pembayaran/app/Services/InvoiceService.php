<?php

namespace App\Services;

use App\Models\AuditLog;
use App\Models\Invoice;
use App\Models\InvoiceItem;
use App\Models\MessageTemplate;
use App\Models\Payment;
use App\Models\PaymentAllocation;
use App\Models\PenaltyRule;
use App\Models\ReminderLog;
use App\Models\Tenancy;
use Carbon\Carbon;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class InvoiceService
{
    /**
     * Generate invoices for a period (defaults to current month: YYYY-MM)
     */
    public function generateInvoicesForPeriod(?string $period = null): int
    {
        $period = $period ?: Carbon::now()->format('Y-m');
        $activeTenancies = Tenancy::with(['room.property.penaltyRule', 'tenant'])
            ->where('status', 'active')
            ->get();

        $count = 0;

        foreach ($activeTenancies as $tenancy) {
            $created = $this->generateForTenancy($tenancy, $period);
            if ($created) {
                $count++;
            }
        }

        return $count;
    }

    /**
     * Generate or get invoice for a tenancy in a specific period
     */
    public function generateForTenancy(Tenancy $tenancy, string $period): ?Invoice
    {
        // Check if invoice already exists
        $existing = Invoice::where('tenancy_id', $tenancy->id)
            ->where('period', $period)
            ->first();

        if ($existing) {
            return null;
        }

        return DB::transaction(function () use ($tenancy, $period) {
            $property = $tenancy->room->property;
            $parts = explode('-', $period);
            $year = (int) $parts[0];
            $month = (int) $parts[1];

            // Due date is due_day of this period month, or last day of month if fewer days
            $maxDaysInMonth = Carbon::createFromDate($year, $month, 1)->daysInMonth;
            $day = min($tenancy->due_day, $maxDaysInMonth);
            $dueDate = Carbon::createFromDate($year, $month, $day)->startOfDay();

            // Issue date is H - creation_days before due date
            $creationDays = $property->bill_creation_days ?? 5;
            $issueDate = $dueDate->copy()->subDays($creationDays);

            $invoice = Invoice::create([
                'tenancy_id' => $tenancy->id,
                'period' => $period,
                'issue_date' => $issueDate->format('Y-m-d'),
                'due_date' => $dueDate->format('Y-m-d'),
                'status' => 'unpaid',
                'total' => $tenancy->rent_amount,
            ]);

            // Add standard rent item
            InvoiceItem::create([
                'invoice_id' => $invoice->id,
                'type' => 'rent',
                'description' => 'Sewa Kamar ' . $tenancy->room->number . ' (' . self::formatIndonesianPeriod($period) . ')',
                'amount' => $tenancy->rent_amount,
            ]);

            // Check if tenancy has credit_balance (FR-6: kelebihan bayar otomatis mengurangi tagihan bulan berikutnya)
            if ($tenancy->credit_balance > 0) {
                $deduct = min($tenancy->credit_balance, $invoice->total);
                InvoiceItem::create([
                    'invoice_id' => $invoice->id,
                    'type' => 'adjustment',
                    'description' => 'Potongan Saldo Kredit',
                    'amount' => -$deduct,
                ]);

                $tenancy->credit_balance -= $deduct;
                $tenancy->save();

                $invoice->recalculateTotal();
            }

            return $invoice;
        });
    }

    /**
     * Recalculate daily penalty if overdue
     */
    public function updatePenalties(): void
    {
        $today = Carbon::today();
        $overdueInvoices = Invoice::with(['tenancy.room.property.penaltyRule', 'items'])
            ->whereIn('status', ['unpaid', 'partial', 'overdue'])
            ->where('due_date', '<', $today)
            ->get();

        foreach ($overdueInvoices as $invoice) {
            $this->applyPenalty($invoice);
        }
    }

    public function applyPenalty(Invoice $invoice): void
    {
        $rule = $invoice->tenancy->room->property->penaltyRule ?? null;
        if (!$rule || !$rule->is_active || $rule->amount_per_day <= 0) {
            $invoice->refreshStatus();
            return;
        }

        $today = Carbon::today();
        $dueDate = Carbon::parse($invoice->due_date);

        if ($today->lte($dueDate)) {
            $invoice->refreshStatus();
            return;
        }

        // Days late
        $daysLate = $today->diffInDays($dueDate);
        $graceDays = $rule->grace_days ?? 3;

        if ($daysLate <= $graceDays) {
            $invoice->refreshStatus();
            return;
        }

        $billableDays = $daysLate - $graceDays;
        $maxDays = $rule->max_days ?? 5;
        $effectiveDays = min($billableDays, $maxDays);
        $penaltyAmount = $effectiveDays * $rule->amount_per_day;

        $penaltyItem = $invoice->items()->where('type', 'penalty')->first();

        if ($penaltyAmount > 0) {
            if ($penaltyItem) {
                $penaltyItem->update([
                    'description' => "Denda Keterlambatan ({$effectiveDays} hari @ Rp" . number_format($rule->amount_per_day, 0, ',', '.') . ")",
                    'amount' => $penaltyAmount,
                ]);
            } else {
                InvoiceItem::create([
                    'invoice_id' => $invoice->id,
                    'type' => 'penalty',
                    'description' => "Denda Keterlambatan ({$effectiveDays} hari @ Rp" . number_format($rule->amount_per_day, 0, ',', '.') . ")",
                    'amount' => $penaltyAmount,
                ]);
            }
        }

        $invoice->recalculateTotal();
    }

    /**
     * Record a payment and allocate to invoice(s)
     */
    public function recordPayment(Tenancy $tenancy, array $data): Payment
    {
        return DB::transaction(function () use ($tenancy, $data) {
            $amount = (int) $data['amount'];
            $method = $data['method'] ?? 'transfer';
            $paidAt = $data['paid_at'] ?? Carbon::today()->format('Y-m-d');
            $refNote = $data['reference_note'] ?? null;
            $status = $data['status'] ?? 'confirmed';

            $payment = Payment::create([
                'tenancy_id' => $tenancy->id,
                'recorded_by_user_id' => Auth::id(),
                'confirmed_by_user_id' => $status === 'confirmed' ? Auth::id() : null,
                'target_invoice_id' => $data['invoice_id'] ?? null,
                'paid_at' => $paidAt,
                'amount' => $amount,
                'method' => $method,
                'status' => $status,
                'source' => Auth::user()?->isStaff() ? 'staff' : 'owner',
                'reference_note' => $refNote,
                'confirmed_at' => $status === 'confirmed' ? now() : null,
            ]);

            if ($status === 'confirmed') {
                $this->allocatePayment($payment, $data['invoice_id'] ?? null);
            }

            AuditLog::create([
                'user_id' => Auth::id(),
                'entity_type' => 'Payment',
                'entity_id' => $payment->id,
                'action' => 'create',
                'new_values' => $payment->toArray(),
            ]);

            return $payment;
        });
    }

    /**
     * Allocate payment to target invoice or unpaid invoices chronologically
     */
    public function allocatePayment(Payment $payment, ?int $targetInvoiceId = null): void
    {
        $tenancy = $payment->tenancy;
        $remainingPayment = $payment->amount;

        // If a specific target invoice was given, prioritize it
        if ($targetInvoiceId) {
            $targetInvoice = Invoice::find($targetInvoiceId);
            if ($targetInvoice && $targetInvoice->tenancy_id === $tenancy->id && $targetInvoice->status !== 'void') {
                $needed = $targetInvoice->remainingAmount();
                $allocated = min($remainingPayment, $needed);

                if ($allocated > 0) {
                    PaymentAllocation::create([
                        'payment_id' => $payment->id,
                        'invoice_id' => $targetInvoice->id,
                        'amount' => $allocated,
                    ]);
                    $remainingPayment -= $allocated;
                    $targetInvoice->refreshStatus();
                }
            }
        }

        // Allocate remaining to oldest unpaid/partial invoices
        if ($remainingPayment > 0) {
            $unpaidInvoices = Invoice::where('tenancy_id', $tenancy->id)
                ->whereIn('status', ['unpaid', 'partial', 'overdue'])
                ->orderBy('due_date', 'asc')
                ->get();

            foreach ($unpaidInvoices as $inv) {
                if ($remainingPayment <= 0) {
                    break;
                }
                $needed = $inv->remainingAmount();
                if ($needed > 0) {
                    $allocated = min($remainingPayment, $needed);
                    PaymentAllocation::create([
                        'payment_id' => $payment->id,
                        'invoice_id' => $inv->id,
                        'amount' => $allocated,
                    ]);
                    $remainingPayment -= $allocated;
                    $inv->refreshStatus();
                }
            }
        }

        // If there is still excess money, record as credit_balance on tenancy (FR-6)
        if ($remainingPayment > 0) {
            $tenancy->credit_balance += $remainingPayment;
            $tenancy->save();
        }
    }

    /**
     * Build WhatsApp URL with formatted template
     */
    public function buildWhatsAppUrl(Invoice $invoice, string $type = 'new_invoice'): string
    {
        $tenancy = $invoice->tenancy;
        $tenant = $tenancy->tenant;
        $property = $tenancy->room->property;

        // Fetch template (custom or default)
        $template = MessageTemplate::where('property_id', $property->id)
            ->where('type', $type)
            ->first();

        if (!$template) {
            $template = MessageTemplate::whereNull('property_id')
                ->where('type', $type)
                ->first();
        }

        $body = $template ? $template->body : (MessageTemplate::getDefaultTemplates()[$type] ?? '');

        // Build variables
        $periodFormatted = self::formatIndonesianPeriod($invoice->period);
        $dueFormatted = Carbon::parse($invoice->due_date)->translatedFormat('d M Y');
        $totalFormatted = 'Rp' . number_format($invoice->remainingAmount() > 0 ? $invoice->remainingAmount() : $invoice->total, 0, ',', '.');

        $rincian = [];
        foreach ($invoice->items as $item) {
            $effective = max(0, $item->amount - $item->waived_amount);
            $rincian[] = "- {$item->description}: Rp" . number_format($effective, 0, ',', '.');
        }
        $rincianText = implode("\n", $rincian);

        $bankInfo = trim(($property->bank_name ?? '') . ' ' . ($property->bank_account_no ?? '') . ' a.n ' . ($property->bank_account_name ?? ''));
        if (empty($bankInfo)) {
            $bankInfo = "Konfirmasi nomor rekening ke pemilik kos.";
        }

        $replacements = [
            '{nama_penghuni}' => $tenant->name,
            '{kamar}' => $tenancy->room->number,
            '{periode}' => $periodFormatted,
            '{rincian}' => $rincianText,
            '{total}' => $totalFormatted,
            '{jatuh_tempo}' => $dueFormatted,
            '{rekening_tujuan}' => $bankInfo,
        ];

        $message = str_replace(array_keys($replacements), array_values($replacements), $body);

        // Record ReminderLog
        ReminderLog::create([
            'invoice_id' => $invoice->id,
            'type' => $type,
            'opened_at' => now(),
        ]);

        $phone = $tenant->whatsapp_number;
        return 'https://wa.me/' . $phone . '?text=' . urlencode($message);
    }

    public function buildPaymentConfirmationWhatsAppUrl(Invoice $invoice, Payment $payment): string
    {
        $invoice->loadMissing([
            'items',
            'tenancy.tenant',
            'tenancy.room.property',
        ]);
        $payment->loadMissing('allocations');

        $tenancy = $invoice->tenancy;
        $tenant = $tenancy->tenant;
        $property = $tenancy->room->property;
        $amountPaid = (int) $payment->allocations
            ->where('invoice_id', $invoice->id)
            ->sum('amount');
        $remainingAmount = $invoice->remainingAmount();
        $periodFormatted = self::formatIndonesianPeriod($invoice->period);
        $dueFormatted = Carbon::parse($invoice->due_date)->translatedFormat('d M Y');
        $rincianText = $invoice->items
            ->map(fn (InvoiceItem $item): string => '- ' . $item->description . ': Rp' . number_format(max(0, $item->amount - $item->waived_amount), 0, ',', '.'))
            ->implode("\n");
        $bankInfo = trim(($property->bank_name ?? '') . ' ' . ($property->bank_account_no ?? '') . ' a.n ' . ($property->bank_account_name ?? ''));
        if ($bankInfo === '') {
            $bankInfo = 'Konfirmasi nomor rekening ke pemilik kos.';
        }

        $template = MessageTemplate::query()
            ->where('property_id', $property->id)
            ->where('type', 'payment_confirmation')
            ->first()
            ?? MessageTemplate::query()
                ->whereNull('property_id')
                ->where('type', 'payment_confirmation')
                ->first();

        $body = $template?->body ?? MessageTemplate::getDefaultTemplates()['payment_confirmation'];
        $paidFormatted = 'Rp' . number_format($amountPaid, 0, ',', '.');
        $remainingFormatted = 'Rp' . number_format($remainingAmount, 0, ',', '.');
        $statusMessage = $remainingAmount > 0
            ? 'Belum lunas'
            : 'Lunas';

        $replacements = [
            '{nama_penghuni}' => $tenant->name,
            '{kamar}' => $tenancy->room->number,
            '{periode}' => $periodFormatted,
            '{rincian}' => $rincianText,
            '{jatuh_tempo}' => $dueFormatted,
            '{rekening_tujuan}' => $bankInfo,
            '{nominal_dibayar}' => $paidFormatted,
            '{tanggal_pembayaran}' => $payment->paid_at->translatedFormat('d M Y'),
            '{total}' => $paidFormatted,
            '{sisa_tagihan}' => $remainingFormatted,
            '{status_tagihan}' => $statusMessage,
        ];

        $message = str_replace(array_keys($replacements), array_values($replacements), $body);

        return 'https://wa.me/' . $tenant->whatsapp_number . '?text=' . urlencode($message);
    }

    public static function formatIndonesianPeriod(string $period): string
    {
        $months = [
            '01' => 'Januari', '02' => 'Februari', '03' => 'Maret',
            '04' => 'April', '05' => 'Mei', '06' => 'Juni',
            '07' => 'Juli', '08' => 'Agustus', '09' => 'September',
            '10' => 'Oktober', '11' => 'November', '12' => 'Desember'
        ];

        $parts = explode('-', $period);
        $m = $parts[1] ?? '01';
        $y = $parts[0] ?? date('Y');

        return ($months[$m] ?? $m) . ' ' . $y;
    }
}
