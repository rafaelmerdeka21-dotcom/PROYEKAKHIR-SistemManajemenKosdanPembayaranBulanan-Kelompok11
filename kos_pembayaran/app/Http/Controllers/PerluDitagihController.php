<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Concerns\ResolvesSelectedProperty;
use App\Models\Invoice;
use App\Models\Property;
use App\Services\InvoiceService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class PerluDitagihController extends Controller
{
    use ResolvesSelectedProperty;

    public function __construct(
        protected InvoiceService $invoiceService
    ) {}

    public function index(Request $request): View
    {
        $user = Auth::user();
        $properties = Property::where('user_id', $user->id)->where('is_active', true)->get();

        $selectedProperty = $this->resolveSelectedProperty($request, $properties);

        $query = Invoice::with([
            'tenancy.tenant',
            'tenancy.room.property',
            'items',
            'reminderLogs' => fn($q) => $q->latest(),
        ])
        ->whereIn('status', ['overdue', 'unpaid', 'partial'])
        ->where('is_handled', false)
        ->whereHas('tenancy.room', fn ($q) => $q->where('property_id', $selectedProperty?->id ?? 0));

        // Ordered by most overdue first (due_date ASC)
        $invoices = $query->orderBy('due_date', 'asc')->get();

        $unhandledRemindersCount = $invoices->count();

        return view('perlu_ditagih.index', [
            'properties' => $properties,
            'selectedProperty' => $selectedProperty,
            'invoices' => $invoices,
            'unhandledRemindersCount' => $unhandledRemindersCount,
        ]);
    }

    public function sendReminder(Invoice $invoice): RedirectResponse
    {
        Gate::authorize('view', $invoice);

        $type = $invoice->status === 'overdue' ? 'overdue_reminder' : 'due_reminder';
        $waUrl = $this->invoiceService->buildWhatsAppUrl($invoice, $type);

        return redirect()->away($waUrl);
    }

    public function markHandled(Invoice $invoice): RedirectResponse
    {
        Gate::authorize('update', $invoice);

        $invoice->is_handled = true;
        $invoice->save();

        return back()->with('toast_success', 'Tagihan berhasil ditandai selesai.');
    }
}
