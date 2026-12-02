<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Concerns\ResolvesSelectedProperty;
use App\Models\Invoice;
use App\Models\Property;
use App\Models\Room;
use App\Models\Tenancy;
use App\Services\InvoiceService;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DashboardController extends Controller
{
    use ResolvesSelectedProperty;

    public function __construct(
        protected InvoiceService $invoiceService
    ) {}

    public function index(Request $request): View
    {
        $user = $request->user();
        $properties = $user->isOwner()
            ? Property::where('user_id', $user->id)->where('is_active', true)->get()
            : $user->assignedProperties()->where('properties.is_active', true)->orderBy('properties.name')->get();
        $propertyIds = $properties->modelKeys();

        $selectedProperty = $this->resolveSelectedProperty($request, $properties);

        // Period navigation (YYYY-MM)
        $currentPeriod = Carbon::now()->format('Y-m');
        $period = (string) $request->query('period', $currentPeriod);
        if (! preg_match('/^\d{4}-(0[1-9]|1[0-2])$/', $period)) {
            $periodDate = Carbon::now()->startOfMonth();
            $period = $periodDate->format('Y-m');
        } else {
            $periodDate = Carbon::createFromFormat('!Y-m', $period);
        }
        if ($period > $currentPeriod) {
            $periodDate = Carbon::now()->startOfMonth();
            $period = $currentPeriod;
        }

        $prevPeriod = $periodDate->copy()->subMonth()->format('Y-m');
        $nextPeriod = $periodDate->copy()->addMonth()->format('Y-m');

        // Automatically trigger generator for missing active tenancies in this period
        if ($user->isOwner()) {
            $this->invoiceService->generateInvoicesForPeriod($period);
            $this->invoiceService->updatePenalties();
        }

        // Check edge case 1: active tenancies without invoice
        $tenanciesWithoutInvoiceCount = Tenancy::where('status', 'active')
            ->whereHas('room', function ($q) use ($selectedProperty, $propertyIds) {
                if ($selectedProperty) {
                    $q->where('property_id', $selectedProperty->id);
                } else {
                    $q->whereIn('property_id', $propertyIds);
                }
            })
            ->whereDoesntHave('invoices', function ($q) use ($period) {
                $q->where('period', $period);
            })
            ->count();

        // Query rooms
        $roomQuery = Room::with([
            'property',
            'activeTenancy.tenant',
            'activeTenancy.invoices' => function ($q) use ($period) {
                $q->where('period', $period)->with(['items', 'paymentAllocations.payment']);
            }
        ])->where('is_active', true)
            ->whereIn('property_id', $propertyIds);

        if ($selectedProperty) {
            $roomQuery->where('property_id', $selectedProperty->id);
        }

        // Search query
        $search = trim((string) $request->query('search', ''));
        if ($search !== '') {
            $roomQuery->where(function ($q) use ($search) {
                $q->where('number', 'like', "%{$search}%")
                    ->orWhereHas('activeTenancy.tenant', function ($tq) use ($search) {
                        $tq->where('name', 'like', "%{$search}%");
                    });
            });
        }

        $rooms = $roomQuery->orderBy('number')->get();

        // Calculate Metrics for this period
        $invoicesQuery = Invoice::where('period', $period)
            ->where('status', '!=', 'void')
            ->whereHas('tenancy.room', function ($q) use ($selectedProperty, $propertyIds) {
                if ($selectedProperty) {
                    $q->where('property_id', $selectedProperty->id);
                } else {
                    $q->whereIn('property_id', $propertyIds);
                }
            });

        $periodInvoices = $invoicesQuery->with(['items', 'paymentAllocations.payment'])->get();

        $billedTotal = $periodInvoices->sum('total');
        $confirmedTotal = $periodInvoices->sum(fn(Invoice $inv) => $inv->paidAmount());
        $uncollectedTotal = max(0, $billedTotal - $confirmedTotal);
        $overdueCount = $periodInvoices->where('status', 'overdue')->count();

        // Map status filter
        $statusFilter = $request->query('status', 'all');

        $filteredRooms = $rooms->filter(function (Room $room) use ($statusFilter) {
            if ($statusFilter === 'all') {
                return true;
            }

            $invoice = $room->activeTenancy?->invoices->first();
            if (!$invoice) {
                return $statusFilter === 'empty' && $room->status === 'empty';
            }

            return $invoice->status === $statusFilter;
        });

        // Sort: Overdue first, then Partial, Unpaid, Paid, Empty
        $sortedRooms = $filteredRooms->sortBy(function (Room $room) {
            $invoice = $room->activeTenancy?->invoices->first();
            if (!$invoice) {
                return 5;
            }
            return match ($invoice->status) {
                'overdue' => 1,
                'partial' => 2,
                'unpaid' => 3,
                'paid' => 4,
                default => 6,
            };
        });

        // Monthly bar chart data (last 6 months ending at selected period, scoped to selected property)
        $monthlyChartData = [];
        if ($user->isOwner()) {
            $chartPeriods = [];
            for ($i = 5; $i >= 0; $i--) {
                $chartMonth = $periodDate->copy()->subMonths($i);
                $chartPeriods[] = [
                    'period' => $chartMonth->format('Y-m'),
                    'label' => $chartMonth->locale('id')->translatedFormat('M y'),
                    'full_label' => InvoiceService::formatIndonesianPeriod($chartMonth->format('Y-m')),
                ];
            }

            $chartInvoices = Invoice::whereIn('period', array_column($chartPeriods, 'period'))
                ->where('status', '!=', 'void')
                ->whereHas('tenancy.room', function ($q) use ($selectedProperty, $propertyIds) {
                    if ($selectedProperty) {
                        $q->where('property_id', $selectedProperty->id);
                    } else {
                        $q->whereIn('property_id', $propertyIds);
                    }
                })
                ->with(['paymentAllocations.payment'])
                ->get()
                ->groupBy('period');

            foreach ($chartPeriods as $item) {
                $monthInvoices = $chartInvoices->get($item['period'], collect());
                $monthBilled = (int) $monthInvoices->sum('total');
                $monthConfirmed = (int) $monthInvoices->sum(fn (Invoice $inv) => $inv->paidAmount());
                $monthUncollected = max(0, $monthBilled - $monthConfirmed);

                $monthlyChartData[] = [
                    'period' => $item['period'],
                    'label' => $item['label'],
                    'full_label' => $item['full_label'],
                    'uncollected' => $monthUncollected,
                    'billed' => $monthBilled,
                    'confirmed' => $monthConfirmed,
                ];
            }
        }

        // Unhandled reminders badge count for the bottom navigation
        $unhandledRemindersCount = $user->isOwner()
            ? Invoice::where('status', '!=', 'paid')
                ->where('status', '!=', 'void')
                ->where('is_handled', false)
                ->whereHas('tenancy.room', fn ($query) => $query->whereIn('property_id', $propertyIds))
                ->count()
            : 0;

        return view('dashboard.index', [
            'properties' => $properties,
            'selectedProperty' => $selectedProperty,
            'period' => $period,
            'periodDate' => $periodDate,
            'currentPeriod' => $currentPeriod,
            'prevPeriod' => $prevPeriod,
            'nextPeriod' => $nextPeriod,
            'search' => $search,
            'statusFilter' => $statusFilter,
            'rooms' => $sortedRooms,
            'billedTotal' => $billedTotal,
            'confirmedTotal' => $confirmedTotal,
            'uncollectedTotal' => $uncollectedTotal,
            'overdueCount' => $overdueCount,
            'tenanciesWithoutInvoiceCount' => $tenanciesWithoutInvoiceCount,
            'unhandledRemindersCount' => $unhandledRemindersCount,
            'monthlyChartData' => $monthlyChartData,
        ]);
    }
}
