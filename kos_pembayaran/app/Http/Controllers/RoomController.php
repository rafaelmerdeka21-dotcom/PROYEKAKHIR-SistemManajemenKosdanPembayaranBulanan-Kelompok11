<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Concerns\ResolvesSelectedProperty;
use App\Http\Requests\StoreRoomRequest;
use App\Http\Requests\UpdateRoomRequest;
use App\Models\Property;
use App\Models\Room;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;

class RoomController extends Controller
{
    use ResolvesSelectedProperty;

    public function index(Request $request): View
    {
        $user = Auth::user();
        $properties = Property::where('user_id', $user->id)->where('is_active', true)->get();

        $selectedProperty = $this->resolveSelectedProperty($request, $properties);

        $rooms = Room::with(['activeTenancy.tenant', 'activeTenancy.invoices'])
            ->where('property_id', $selectedProperty?->id ?? 0)
            ->where('is_active', true)
            ->orderBy('number')
            ->get();

        $occupiedCount = $rooms->where('status', 'occupied')->count();
        $emptyCount = $rooms->where('status', 'empty')->count();

        return view('rooms.index', [
            'properties' => $properties,
            'selectedProperty' => $selectedProperty,
            'rooms' => $rooms,
            'roomTypeOptions' => Room::TYPE_OPTIONS,
            'occupiedCount' => $occupiedCount,
            'emptyCount' => $emptyCount,
        ]);
    }

    /**
     * Modul 3: Menggunakan Form Request & $request->validated()
     */
    public function store(StoreRoomRequest $request): RedirectResponse
    {
        $validated = $request->validated();
        $photoPath = $request->hasFile('photo')
            ? $request->file('photo')->store('room-photos', config('filesystems.uploads.public'))
            : null;

        Room::create([
            'property_id' => $validated['property_id'],
            'number' => $validated['number'],
            'room_type' => $validated['room_type'],
            'photo_path' => $photoPath,
            'default_rent' => Room::priceForType($validated['room_type']),
            'status' => 'empty',
            'is_active' => true,
        ]);

        return back()->with('toast_success', 'Kamar baru berhasil ditambahkan.');
    }

    /**
     * Modul 3: Update dengan Form Request & Modul 6: Policy Authorization
     */
    public function update(UpdateRoomRequest $request, Room $room): RedirectResponse
    {
        Gate::authorize('update', $room);

        $validated = $request->validated();
        $photoPath = $room->photo_path;

        if ($request->hasFile('photo')) {
            $newPhotoPath = $request->file('photo')->store('room-photos', config('filesystems.uploads.public'));
            if ($photoPath) {
                Storage::disk(config('filesystems.uploads.public'))->delete($photoPath);
            }
            $photoPath = $newPhotoPath;
        } elseif ($request->boolean('remove_photo') && $photoPath) {
            Storage::disk(config('filesystems.uploads.public'))->delete($photoPath);
            $photoPath = null;
        }

        $room->update([
            'number' => $validated['number'],
            'room_type' => $validated['room_type'],
            'photo_path' => $photoPath,
            'default_rent' => Room::priceForType($validated['room_type']),
        ]);

        return back()->with('toast_success', 'Data kamar berhasil diperbarui.');
    }

    /**
     * Modul 6: Policy IDOR Check pada delete
     */
    public function destroy(Room $room): RedirectResponse
    {
        Gate::authorize('delete', $room);

        if ($room->activeTenancy()->exists()) {
            return back()->withErrors([
                'room' => 'Kamar masih ditempati. Akhiri hunian terlebih dahulu sebelum menonaktifkan kamar.',
            ]);
        }

        $room->is_active = false;
        $room->save();

        return back()->with('toast_success', 'Kamar berhasil dinonaktifkan.');
    }
}
