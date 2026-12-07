<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Concerns\ResolvesSelectedProperty;
use App\Models\Invoice;
use App\Models\Payment;
use App\Models\Property;
use App\Models\Room;
use App\Services\InvoiceService;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class ReportController extends Controller
{
    use ResolvesSelectedProperty;

    public function index(Request $request): View
    {
        $user = Auth::user();
        $properties = Property::where('user_id', $user->id)->where('is_active', true)->get();

        $selectedProperty = $this->resolveSelectedProperty($request, $properties);

        $period = $request->query('period', Carbon::now()->format('Y-m'));
        try {
            $periodDate = Carbon::createFromFormat('Y-m', $period)->startOfMonth();
        } catch (\Exception $e) {
            $periodDate = Carbon::now()->startOfMonth();
            $period = $periodDate->format('Y-m');
        }

        $prevPeriod = $periodDate->copy()->subMonth()->format('Y-m');
        $nextPeriod = $periodDate->copy()->addMonth()->format('Y-m');

        // Cash-basis confirmed income for this month (FR-10: based on paid_at date)
        $startOfMonth = $periodDate->copy()->startOfMonth()->format('Y-m-d');
        $endOfMonth = $periodDate->copy()->endOfMonth()->format('Y-m-d');

        $propertyIds = $properties->modelKeys();

        $cashIncomeQuery = Payment::where('status', 'confirmed')
            ->whereBetween('paid_at', [$startOfMonth, $endOfMonth])
            ->whereHas('tenancy.room', function ($q) use ($selectedProperty, $propertyIds) {
                if ($selectedProperty) {
                    $q->where('property_id', $selectedProperty->id);
                } else {
                    $q->whereIn('property_id', $propertyIds);
                }
            });

        $confirmedCashIncome = $cashIncomeQuery->sum('amount');

        // Invoices for this period
        $invoicesQuery = Invoice::where('period', $period)
            ->where('status', '!=', 'void')
            ->whereHas('tenancy.room', function ($q) use ($selectedProperty, $propertyIds) {
                if ($selectedProperty) {
                    $q->where('property_id', $selectedProperty->id);
                } else {
                    $q->whereIn('property_id', $propertyIds);
                }
            })
            ->with(['tenancy.tenant', 'tenancy.room', 'items', 'paymentAllocations.payment']);

        $invoices = $invoicesQuery->get();

        $totalBilled = $invoices->sum('total');
        $totalPaidOnPeriodInvoices = $invoices->sum(fn(Invoice $inv) => $inv->paidAmount());
        $totalUncollected = max(0, $totalBilled - $totalPaidOnPeriodInvoices);

        // Penalties billed
        $totalPenalties = 0;
        foreach ($invoices as $inv) {
            foreach ($inv->items as $item) {
                if ($item->type === 'penalty') {
                    $totalPenalties += max(0, $item->amount - $item->waived_amount);
                }
            }
        }

        $paidRoomsCount = $invoices->where('status', 'paid')->count();
        $unpaidRoomsCount = $invoices->whereIn('status', ['unpaid', 'overdue', 'partial'])->count();

        return view('reports.index', [
            'properties' => $properties,
            'selectedProperty' => $selectedProperty,
            'period' => $period,
            'periodDate' => $periodDate,
            'prevPeriod' => $prevPeriod,
            'nextPeriod' => $nextPeriod,
            'confirmedCashIncome' => $confirmedCashIncome,
            'totalBilled' => $totalBilled,
            'totalUncollected' => $totalUncollected,
            'totalPenalties' => $totalPenalties,
            'paidRoomsCount' => $paidRoomsCount,
            'unpaidRoomsCount' => $unpaidRoomsCount,
            'invoices' => $invoices,
        ]);
    }

    public function exportCsv(Request $request): Response
    {
        $user = Auth::user();
        $properties = Property::where('user_id', $user->id)->where('is_active', true)->get();
        $period = (string) $request->query('period', Carbon::now()->format('Y-m'));
        $propertyIds = $properties->modelKeys();

        $property = $this->resolveSelectedProperty($request, $properties);

        $invoices = Invoice::where('period', $period)
            ->where('status', '!=', 'void')
            ->whereHas('tenancy.room', function ($rq) use ($property, $propertyIds): void {
                if ($property) {
                    $rq->where('property_id', $property->id);
                } else {
                    $rq->whereIn('property_id', $propertyIds);
                }
            })
            ->with(['tenancy.tenant', 'tenancy.room.property', 'paymentAllocations.payment'])
            ->get()
            ->sortBy(fn (Invoice $inv) => $inv->tenancy->room->number);

        $filename = 'laporan-kosku-' . ($property ? str()->slug($property->name) . '-' : '') . $period . '.csv';

        $headers = [
            'Content-Type' => 'text/csv; charset=UTF-8',
            'Content-Disposition' => "attachment; filename=\"{$filename}\"",
            'Pragma' => 'no-cache',
            'Cache-Control' => 'must-revalidate, post-check=0, pre-check=0',
            'Expires' => '0',
        ];

        $stream = fopen('php://temp', 'r+');
        fwrite($stream, "\xEF\xBB\xBF");
        fwrite($stream, "sep=;\r\n");

        fputcsv($stream, ['LAPORAN PEMASUKAN KOSKU'], ';');
        fputcsv($stream, ['Properti', $property ? $property->name : 'Semua Properti'], ';');
        fputcsv($stream, ['Periode', InvoiceService::formatIndonesianPeriod($period)], ';');
        fputcsv($stream, ['Tanggal Cetak', Carbon::now()->translatedFormat('d M Y, H:i')], ';');
        fputcsv($stream, [], ';');

        fputcsv($stream, [
            'No',
            'Properti',
            'Kamar',
            'Penghuni',
            'Status',
            'Total Tagihan (Rp)',
            'Terbayar (Rp)',
            'Sisa Tagihan (Rp)',
            'Jatuh Tempo',
        ], ';');

        $no = 1;
        $sumBilled = 0;
        $sumPaid = 0;
        $sumRemaining = 0;

        foreach ($invoices as $inv) {
            $paid = (int) $inv->paidAmount();
            $remaining = max(0, (int) $inv->total - $paid);
            $sumBilled += (int) $inv->total;
            $sumPaid += $paid;
            $sumRemaining += $remaining;

            fputcsv($stream, [
                $no++,
                $inv->tenancy->room->property->name,
                $inv->tenancy->room->number,
                $inv->tenancy->tenant->name,
                $inv->status_label,
                (int) $inv->total,
                $paid,
                $remaining,
                Carbon::parse($inv->due_date)->format('d/m/Y'),
            ], ';');
        }

        fputcsv($stream, [
            '',
            '',
            '',
            'TOTAL',
            '',
            $sumBilled,
            $sumPaid,
            $sumRemaining,
            '',
        ], ';');

        rewind($stream);
        $content = stream_get_contents($stream) ?: '';
        fclose($stream);

        return response($content, 200, $headers);
    }

    public function printPdf(Request $request): View
    {
        $user = Auth::user();
        $properties = Property::where('user_id', $user->id)->where('is_active', true)->get();
        $selectedProperty = $this->resolveSelectedProperty($request, $properties);

        $period = (string) $request->query('period', Carbon::now()->format('Y-m'));
        try {
            $periodDate = Carbon::createFromFormat('Y-m', $period)->startOfMonth();
        } catch (\Exception $e) {
            $periodDate = Carbon::now()->startOfMonth();
            $period = $periodDate->format('Y-m');
        }

        $startOfMonth = $periodDate->copy()->startOfMonth()->format('Y-m-d');
        $endOfMonth = $periodDate->copy()->endOfMonth()->format('Y-m-d');
        $propertyIds = $properties->modelKeys();

        $confirmedCashIncome = Payment::where('status', 'confirmed')
            ->whereBetween('paid_at', [$startOfMonth, $endOfMonth])
            ->whereHas('tenancy.room', function ($q) use ($selectedProperty, $propertyIds): void {
                if ($selectedProperty) {
                    $q->where('property_id', $selectedProperty->id);
                } else {
                    $q->whereIn('property_id', $propertyIds);
                }
            })
            ->sum('amount');

        $invoices = Invoice::where('period', $period)
            ->where('status', '!=', 'void')
            ->whereHas('tenancy.room', function ($q) use ($selectedProperty, $propertyIds): void {
                if ($selectedProperty) {
                    $q->where('property_id', $selectedProperty->id);
                } else {
                    $q->whereIn('property_id', $propertyIds);
                }
            })
            ->with(['tenancy.tenant', 'tenancy.room.property', 'items', 'paymentAllocations.payment'])
            ->get()
            ->sortBy(fn (Invoice $inv) => $inv->tenancy->room->number);

        $totalBilled = (int) $invoices->sum('total');
        $totalPaid = (int) $invoices->sum(fn (Invoice $inv) => $inv->paidAmount());
        $totalUncollected = max(0, $totalBilled - $totalPaid);

        $totalPenalties = 0;
        foreach ($invoices as $inv) {
            foreach ($inv->items as $item) {
                if ($item->type === 'penalty') {
                    $totalPenalties += max(0, (int) $item->amount - (int) $item->waived_amount);
                }
            }
        }

        return view('reports.print', [
            'owner' => $user,
            'selectedProperty' => $selectedProperty,
            'period' => $period,
            'confirmedCashIncome' => (int) $confirmedCashIncome,
            'totalBilled' => $totalBilled,
            'totalPaid' => $totalPaid,
            'totalUncollected' => $totalUncollected,
            'totalPenalties' => $totalPenalties,
            'invoices' => $invoices,
        ]);
    }
}
