<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Concerns\ResolvesSelectedProperty;
use App\Models\Property;
use App\Models\StaffReport;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class StaffReportController extends Controller
{
    use ResolvesSelectedProperty;

    public function staffIndex(Request $request): View
    {
        $user = $request->user();
        abort_unless($user instanceof User && $user->isStaff(), 403);

        $properties = $user->assignedProperties()
            ->where('properties.is_active', true)
            ->orderBy('properties.name')
            ->get();

        $reports = StaffReport::where('staff_user_id', $user->id)
            ->with(['property', 'repliedBy'])
            ->latest()
            ->paginate(20);

        return view('staff.reports', [
            'properties' => $properties,
            'reports' => $reports,
        ]);
    }

    public function staffStore(Request $request): RedirectResponse
    {
        $user = $request->user();
        abort_unless($user instanceof User && $user->isStaff(), 403);

        $assignedPropertyIds = $user->assignedProperties()
            ->where('properties.is_active', true)
            ->pluck('properties.id')
            ->all();

        $validated = $request->validate([
            'property_id' => ['required', 'integer', Rule::in($assignedPropertyIds)],
            'subject' => ['required', 'string', 'max:150'],
            'message' => ['required', 'string', 'max:5000'],
        ], [
            'property_id.required' => 'Pilih properti kos terlebih dahulu.',
            'property_id.in' => 'Properti tidak termasuk dalam penugasan Anda.',
            'subject.required' => 'Judul laporan wajib diisi.',
            'subject.max' => 'Judul laporan maksimal 150 karakter.',
            'message.required' => 'Isi laporan wajib diisi.',
            'message.max' => 'Isi laporan maksimal 5.000 karakter.',
        ]);

        StaffReport::create([
            'property_id' => (int) $validated['property_id'],
            'staff_user_id' => $user->id,
            'subject' => $validated['subject'],
            'message' => $validated['message'],
            'status' => 'open',
        ]);

        return back()->with('toast_success', 'Laporan petugas berhasil dikirim kepada pemilik kos.');
    }

    public function ownerIndex(Request $request): View
    {
        $user = $request->user();
        $properties = Property::where('user_id', $user->id)->where('is_active', true)->get();
        $selectedProperty = $this->resolveSelectedProperty($request, $properties);

        $reports = StaffReport::query()
            ->where('property_id', $selectedProperty?->id ?? 0)
            ->with(['property', 'staff', 'repliedBy'])
            ->latest()
            ->paginate(20)
            ->withQueryString();

        return view('reports.staff-index', [
            'properties' => $properties,
            'selectedProperty' => $selectedProperty,
            'reports' => $reports,
        ]);
    }

    public function reply(Request $request, StaffReport $report): RedirectResponse
    {
        $report->load('property');
        abort_unless((int) $report->property->user_id === (int) $request->user()->id, 403);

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

        return back()->with('toast_success', 'Respon laporan petugas berhasil dikirim.');
    }
}
