<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreRoomRequest;
use App\Http\Requests\UpdateRoomRequest;
use App\Http\Resources\RoomResource;
use App\Models\Room;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Symfony\Component\HttpFoundation\Response;

class RoomApiController extends Controller
{
    /**
     * Modul 4: GET /api/v1/rooms
     */
    public function index(Request $request): AnonymousResourceCollection
    {
        $user = $request->user();

        $rooms = Room::with(['property', 'activeTenancy.tenant'])
            ->whereHas('property', fn ($q) => $q->where('user_id', $user->id))
            ->when($request->query('status'), fn ($q, $status) => $q->where('status', $status))
            ->when($request->query('search'), function ($q, $search) {
                $q->where('number', 'like', "%{$search}%");
            })
            ->orderBy('number')
            ->paginate($request->integer('per_page', 10))
            ->withQueryString();

        return RoomResource::collection($rooms);
    }

    /**
     * Modul 4: POST /api/v1/rooms
     */
    public function store(StoreRoomRequest $request): JsonResponse
    {
        $validated = $request->validated();

        $exists = Room::where('property_id', $validated['property_id'])
            ->where('number', $validated['number'])
            ->whereNull('deleted_at')
            ->exists();

        if ($exists) {
            return response()->json([
                'status' => 'error',
                'message' => 'Kamar dengan nomor tersebut sudah terdaftar pada kos ini.',
            ], Response::HTTP_UNPROCESSABLE_ENTITY); // 422
        }

        $room = Room::create([
            'property_id' => $validated['property_id'],
            'number' => $validated['number'],
            'room_type' => $validated['room_type'],
            'default_rent' => Room::priceForType($validated['room_type']),
            'status' => 'empty',
            'is_active' => true,
        ]);

        return response()->json([
            'status' => 'success',
            'message' => 'Kamar berhasil dibuat.',
            'data' => new RoomResource($room->load('property')),
        ], Response::HTTP_CREATED); // 201
    }

    /**
     * Modul 4: GET /api/v1/rooms/{room}
     */
    public function show(Request $request, Room $room): JsonResponse
    {
        // Modul 6: Policy IDOR Check
        if ($request->user()->cannot('view', $room)) {
            return response()->json([
                'status' => 'error',
                'message' => 'Anda tidak memiliki hak akses ke data kamar ini.',
            ], Response::HTTP_FORBIDDEN); // 403
        }

        return response()->json([
            'status' => 'success',
            'data' => new RoomResource($room->load(['property', 'activeTenancy.tenant'])),
        ], Response::HTTP_OK); // 200
    }

    /**
     * Modul 4: PUT/PATCH /api/v1/rooms/{room}
     */
    public function update(UpdateRoomRequest $request, Room $room): JsonResponse
    {
        if ($request->user()->cannot('update', $room)) {
            return response()->json([
                'status' => 'error',
                'message' => 'Anda tidak memiliki hak akses untuk mengubah kamar ini.',
            ], Response::HTTP_FORBIDDEN);
        }

        $validated = $request->validated();
        $room->update([
            ...$validated,
            'default_rent' => Room::priceForType($validated['room_type']),
        ]);

        return response()->json([
            'status' => 'success',
            'message' => 'Data kamar berhasil diperbarui.',
            'data' => new RoomResource($room->load('property')),
        ], Response::HTTP_OK);
    }

    /**
     * Modul 4: DELETE /api/v1/rooms/{room}
     */
    public function destroy(Request $request, Room $room): JsonResponse|Response
    {
        if ($request->user()->cannot('delete', $room)) {
            return response()->json([
                'status' => 'error',
                'message' => 'Anda tidak memiliki izin menghapus kamar ini.',
            ], Response::HTTP_FORBIDDEN);
        }

        if ($room->activeTenancy()->exists()) {
            return response()->json([
                'status' => 'error',
                'message' => 'Kamar masih berstatus dihuni. Akhiri hunian terlebih dahulu.',
            ], Response::HTTP_UNPROCESSABLE_ENTITY); // 422
        }

        $room->is_active = false;
        $room->save();

        return response()->noContent(); // 204
    }
}
