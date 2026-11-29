<?php

namespace App\Http\Controllers\Concerns;

use App\Models\Property;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Http\Request;

trait ResolvesSelectedProperty
{
    /**
     * Resolve the active property from query string or session, persisting valid selections.
     *
     * @param  Collection<int, Property>  $properties
     */
    protected function resolveSelectedProperty(Request $request, Collection $properties): ?Property
    {
        $requestedPropertyId = filter_var($request->query('property_id'), FILTER_VALIDATE_INT);
        if ($requestedPropertyId !== false) {
            $requestedProperty = $properties->firstWhere('id', $requestedPropertyId);
            if ($requestedProperty instanceof Property) {
                $request->session()->put('selected_property_id', $requestedProperty->id);

                return $requestedProperty;
            }
        }

        $sessionPropertyId = filter_var($request->session()->get('selected_property_id'), FILTER_VALIDATE_INT);
        if ($sessionPropertyId !== false) {
            $sessionProperty = $properties->firstWhere('id', $sessionPropertyId);
            if ($sessionProperty instanceof Property) {
                return $sessionProperty;
            }
        }

        $fallback = $properties->first();
        if ($fallback instanceof Property) {
            $request->session()->put('selected_property_id', $fallback->id);
        }

        return $fallback;
    }
}
