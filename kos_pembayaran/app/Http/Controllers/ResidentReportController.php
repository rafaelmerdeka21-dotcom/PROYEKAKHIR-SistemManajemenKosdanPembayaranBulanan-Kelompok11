<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Concerns\ResolvesSelectedProperty;
use App\Models\Property;
use App\Models\ResidentReport;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ResidentReportController extends Controller
{
    use ResolvesSelectedProperty;

    public function index(Request $request): View
    {
        $user = $request->user();
        $properties = Property::where('user_id', $user->id)->where('is_active', true)->get();
        $selectedProperty = $this->resolveSelectedProperty($request, $properties);

        $reports = ResidentReport::query()
            ->whereHas('tenancy.room', fn ($query) => $query->where('property_id', $selectedProperty?->id ?? 0))
            ->with(['resident', 'tenancy.tenant', 'tenancy.room.property', 'repliedBy'])
            ->latest()
            ->paginate(20)
            ->withQueryString();

        return view('reports.resident-index', [
            'properties' => $properties,
            'selectedProperty' => $selectedProperty,
            'reports' => $reports,
        ]);
    }

    public function reply(Request $request, ResidentReport $report): RedirectResponse
    {
        $report->load('tenancy.room.property');
        abort_unless((int) $report->tenancy->room->property->user_id === (int) $request->user()->id, 403);

        $validated = $request->validate([
            'owner_reply' => ['required', 'string', 'max:5000'],
        ], [
            'owner_reply.required' => 'Respon laporan wajib diisi.',
            'owner_reply.max' => 'Respon laporan maksimal 5.000 karakter.',
        ]);

        $report->update([
            'owner_reply' => $validated['owner_reply'],
            'replied_by_user_id' => $request->user()->id,
            'replied_at' => now(),
            'status' => 'responded',
        ]);

        return back()->with('toast_success', 'Respon laporan berhasil dikirim kepada penghuni.');
    }
}
