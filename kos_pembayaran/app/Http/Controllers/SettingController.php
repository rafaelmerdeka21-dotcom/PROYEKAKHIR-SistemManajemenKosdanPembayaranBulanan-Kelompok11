<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Concerns\ResolvesSelectedProperty;
use App\Http\Requests\UpdatePropertyRequest;
use App\Models\MessageTemplate;
use App\Models\PenaltyRule;
use App\Models\Property;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class SettingController extends Controller
{
    use ResolvesSelectedProperty;

    public function index(Request $request): View
    {
        $user = Auth::user();
        $properties = Property::with('penaltyRule')->where('user_id', $user->id)->get();

        $selectedProperty = $this->resolveSelectedProperty($request, $properties);

        $penaltyRule = $selectedProperty?->penaltyRule;

        return view('settings.index', [
            'properties' => $properties,
            'selectedProperty' => $selectedProperty,
            'penaltyRule' => $penaltyRule,
        ]);
    }

    /**
     * Modul 3: Update dengan Form Request & Modul 6: Policy Check
     */
    public function updateProperty(UpdatePropertyRequest $request, Property $property): RedirectResponse
    {
        Gate::authorize('update', $property);

        $validated = $request->validated();

        $property->update([
            'name' => $validated['name'],
            'address' => $validated['address'] ?? null,
            'timezone' => $validated['timezone'],
            'bank_name' => $validated['bank_name'] ?? null,
            'bank_account_no' => $validated['bank_account_no'] ?? null,
            'bank_account_name' => $validated['bank_account_name'] ?? null,
            'utilities_mode' => $validated['utilities_mode'],
            'bill_creation_days' => (int) $validated['bill_creation_days'],
        ]);

        $isPenaltyActive = $request->boolean('is_penalty_active');
        $rule = PenaltyRule::firstOrNew(['property_id' => $property->id]);
        $rule->is_active = $isPenaltyActive;
        $rule->amount_per_day = (int) ($validated['amount_per_day'] ?? 5000);
        $rule->grace_days = (int) ($validated['grace_days'] ?? 3);
        $rule->max_days = (int) ($validated['max_days'] ?? 5);
        $rule->save();

        return back()->with('toast_success', 'Pengaturan properti dan denda berhasil disimpan. (Aturan denda baru berlaku untuk tagihan berikutnya)');
    }

    public function templates(Request $request): View
    {
        $user = Auth::user();
        $properties = Property::where('user_id', $user->id)->get();
        $selectedProperty = $this->resolveSelectedProperty($request, $properties);

        $defaultTemplates = MessageTemplate::getDefaultTemplates();
        $templates = [];

        foreach ($defaultTemplates as $type => $defaultBody) {
            $template = $selectedProperty
                ? MessageTemplate::where('property_id', $selectedProperty->id)
                    ->where('type', $type)
                    ->first()
                : null;

            $templates[$type] = $template ? $template->body : $defaultBody;
        }

        return view('settings.templates', [
            'properties' => $properties,
            'selectedProperty' => $selectedProperty,
            'templates' => $templates,
        ]);
    }

    public function updateTemplates(Request $request): RedirectResponse
    {
        $allowedTypes = array_keys(MessageTemplate::getDefaultTemplates());

        $validated = $request->validate([
            'property_id' => ['required', 'exists:properties,id'],
            'templates' => ['required', 'array'],
            'templates.*' => ['required', 'string', 'max:2000'],
        ]);

        $propertyId = $validated['property_id'];
        $property = Property::findOrFail($propertyId);
        Gate::authorize('update', $property);

        foreach ($validated['templates'] as $type => $body) {
            if (! in_array($type, $allowedTypes, true)) {
                continue;
            }

            MessageTemplate::updateOrCreate(
                ['property_id' => $propertyId, 'type' => $type],
                ['body' => $body]
            );
        }

        return back()->with('toast_success', 'Template pesan WhatsApp berhasil diperbarui.');
    }
}
