<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Concerns\ResolvesSelectedProperty;
use App\Models\Property;
use App\Models\ResidentReport;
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
            ->with(['resident', 'tenancy.tenant', 'tenancy.room.property'])
            ->latest()
            ->paginate(20)
            ->withQueryString();

        return view('reports.resident-index', [
            'properties' => $properties,
            'selectedProperty' => $selectedProperty,
            'reports' => $reports,
        ]);
    }
}
