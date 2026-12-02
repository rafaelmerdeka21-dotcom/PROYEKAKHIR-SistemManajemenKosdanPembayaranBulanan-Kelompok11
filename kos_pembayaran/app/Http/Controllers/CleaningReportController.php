<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Concerns\ResolvesSelectedProperty;
use App\Models\CleaningReport;
use App\Models\Property;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\Response as SymfonyResponse;
use Throwable;

class CleaningReportController extends Controller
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

        $weekStart = now()->startOfWeek()->toDateString();
        $weekEnd = now()->endOfWeek()->toDateString();

        $submittedThisWeek = CleaningReport::where('staff_user_id', $user->id)
            ->whereBetween('cleaned_at', [$weekStart, $weekEnd])
            ->exists();

        $reports = CleaningReport::where('staff_user_id', $user->id)
            ->with('property')
            ->latest('cleaned_at')
            ->latest('id')
            ->paginate(15);

        return view('staff.cleaning', [
            'properties' => $properties,
            'submittedThisWeek' => $submittedThisWeek,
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
            'cleaned_at' => ['required', 'date', 'before_or_equal:today'],
            'area' => ['required', 'string', 'max:150'],
            'notes' => ['nullable', 'string', 'max:2000'],
            'photo' => ['required', 'image', 'mimes:jpg,jpeg,png', 'max:5120'],
        ], [
            'property_id.required' => 'Pilih properti kos terlebih dahulu.',
            'property_id.in' => 'Properti tidak termasuk dalam penugasan Anda.',
            'cleaned_at.required' => 'Tanggal pembersihan wajib diisi.',
            'cleaned_at.before_or_equal' => 'Tanggal pembersihan tidak boleh melebihi hari ini.',
            'area.required' => 'Area yang dibersihkan wajib diisi.',
            'area.max' => 'Nama area maksimal 150 karakter.',
            'photo.required' => 'Foto bukti pembersihan wajib diunggah.',
            'photo.image' => 'File bukti harus berupa gambar.',
            'photo.mimes' => 'Foto harus berformat JPG atau PNG.',
            'photo.max' => 'Ukuran foto maksimal 5 MB.',
        ]);

        $photoFile = $validated['photo'];
        $mimeType = $photoFile->getMimeType() ?? 'image/jpeg';
        $rawBytes = @file_get_contents($photoFile->getRealPath());
        $base64Data = $rawBytes !== false ? base64_encode($rawBytes) : null;
        $hasFileDataColumn = Schema::hasColumn('cleaning_reports', 'file_data');

        $path = false;
        try {
            $path = $photoFile->store('cleaning-reports', 'local');
        } catch (Throwable) {
            $path = false;
        }

        $extension = $mimeType === 'image/png' ? 'png' : 'jpg';
        if ($path === false) {
            if ($hasFileDataColumn && $base64Data !== null) {
                $path = 'db:cleaning-reports/'.Str::uuid().'.'.$extension;
            } else {
                throw new \RuntimeException('Foto bukti kebersihan gagal disimpan.');
            }
        }

        $attributes = [
            'property_id' => (int) $validated['property_id'],
            'staff_user_id' => $user->id,
            'cleaned_at' => $validated['cleaned_at'],
            'area' => $validated['area'],
            'notes' => $validated['notes'] ?? null,
            'file_path' => $path,
            'mime_type' => $mimeType,
        ];

        if ($hasFileDataColumn && $base64Data !== null) {
            $attributes['file_data'] = $base64Data;
        }

        CleaningReport::create($attributes);

        return back()->with('toast_success', 'Laporan kebersihan beserta foto berhasil dikirim.');
    }

    public function ownerIndex(Request $request): View
    {
        $user = $request->user();
        $properties = Property::where('user_id', $user->id)->where('is_active', true)->get();
        $selectedProperty = $this->resolveSelectedProperty($request, $properties);

        $reports = CleaningReport::query()
            ->where('property_id', $selectedProperty?->id ?? 0)
            ->with(['property', 'staff'])
            ->latest('cleaned_at')
            ->latest('id')
            ->paginate(20)
            ->withQueryString();

        return view('reports.cleaning-index', [
            'properties' => $properties,
            'selectedProperty' => $selectedProperty,
            'reports' => $reports,
        ]);
    }

    public function showPhoto(Request $request, CleaningReport $cleaningReport): SymfonyResponse
    {
        $cleaningReport->load('property');
        $user = $request->user();

        $canView = (int) $cleaningReport->staff_user_id === (int) $user->id
            || ($user->isOwner() && (int) $cleaningReport->property->user_id === (int) $user->id);

        abort_unless($canView, 403);

        $extension = $cleaningReport->mime_type === 'image/png' ? 'png' : 'jpg';
        $filename = 'kebersihan-'.$cleaningReport->id.'.'.$extension;

        if (! empty($cleaningReport->file_data)) {
            $binary = base64_decode($cleaningReport->file_data, true);
            if ($binary !== false) {
                return response($binary, 200, [
                    'Content-Type' => $cleaningReport->mime_type,
                    'Content-Disposition' => 'inline; filename="'.$filename.'"',
                    'X-Content-Type-Options' => 'nosniff',
                ]);
            }
        }

        return Storage::disk('local')->download(
            $cleaningReport->file_path,
            $filename,
            ['X-Content-Type-Options' => 'nosniff'],
        );
    }
}
