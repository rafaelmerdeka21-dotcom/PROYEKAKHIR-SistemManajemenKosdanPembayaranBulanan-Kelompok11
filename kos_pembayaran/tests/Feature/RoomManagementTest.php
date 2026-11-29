<?php

namespace Tests\Feature;

use App\Models\Property;
use App\Models\Room;
use App\Models\Tenancy;
use App\Models\Tenant;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class RoomManagementTest extends TestCase
{
    use RefreshDatabase;

    private User $owner;

    private Property $property;

    protected function setUp(): void
    {
        parent::setUp();

        $this->owner = User::factory()->create();
        $this->property = Property::create([
            'user_id' => $this->owner->id,
            'name' => 'Kos Uji',
            'utilities_mode' => 'included',
            'bill_creation_days' => 5,
            'is_active' => true,
        ]);
    }

    public function test_room_page_renders_its_dialog_scripts(): void
    {
        $response = $this->actingAs($this->owner)->get(route('rooms.index'));

        $response->assertOk()
            ->assertSee('<dialog id="addRoomModal"', false)
            ->assertSee('function openModal', false)
            ->assertSee('Ekonomis / Standar')
            ->assertSee('Rp1.400.000/bulan')
            ->assertDontSee('name="default_rent"', false);
    }

    public function test_owner_can_create_and_update_a_room(): void
    {
        $this->actingAs($this->owner);

        $createResponse = $this->from(route('rooms.index'))->post(route('rooms.store'), [
            'property_id' => $this->property->id,
            'number' => 'A-01',
            'room_type' => 'economical',
            'default_rent' => 1250000,
            'form_action' => 'create_room',
        ]);

        $createResponse->assertSessionHasNoErrors()
            ->assertSessionHas('toast_success');

        $room = Room::where('property_id', $this->property->id)
            ->where('number', 'A-01')
            ->firstOrFail();

        $updateResponse = $this->from(route('rooms.index'))->put(route('rooms.update', $room), [
            'number' => 'A-02',
            'room_type' => 'regular',
            'default_rent' => 1350000,
            'form_action' => 'update_room',
            'room_id' => $room->id,
        ]);

        $updateResponse->assertSessionHasNoErrors()
            ->assertSessionHas('toast_success');
        $this->assertDatabaseHas('rooms', [
            'id' => $room->id,
            'number' => 'A-02',
            'room_type' => 'regular',
            'default_rent' => 850000,
        ]);
    }

    public function test_room_type_is_required_and_price_cannot_be_overridden(): void
    {
        $this->actingAs($this->owner);

        $this->from(route('rooms.index'))
            ->post(route('rooms.store'), [
                'property_id' => $this->property->id,
                'number' => 'A-03',
                'room_type' => 'custom',
                'default_rent' => 300000,
            ])
            ->assertSessionHasErrors('room_type');

        $this->post(route('rooms.store'), [
            'property_id' => $this->property->id,
            'number' => 'A-04',
            'room_type' => 'exclusive',
            'default_rent' => 300000,
        ])->assertSessionHasNoErrors();

        $this->assertDatabaseHas('rooms', [
            'number' => 'A-04',
            'room_type' => 'exclusive',
            'default_rent' => 1400000,
        ]);
    }

    public function test_legacy_room_must_be_assigned_a_type_before_check_in(): void
    {
        $room = Room::create([
            'property_id' => $this->property->id,
            'number' => 'LEGACY-01',
            'default_rent' => 1000000,
            'status' => 'empty',
            'is_active' => true,
        ]);

        $this->actingAs($this->owner)
            ->get(route('tenancies.create', $room))
            ->assertRedirect(route('rooms.index'))
            ->assertSessionHasErrors('room');
    }

    public function test_room_number_must_be_unique_within_the_same_property(): void
    {
        $existingRoom = $this->createRoom('C-01');

        $this->actingAs($this->owner);

        $createResponse = $this->from(route('rooms.index'))->post(route('rooms.store'), [
            'property_id' => $this->property->id,
            'number' => $existingRoom->number,
            'room_type' => 'regular',
            'default_rent' => 1000000,
            'form_action' => 'create_room',
        ]);

        $createResponse->assertSessionHasErrors('number')
            ->assertSessionHas('_old_input.form_action', 'create_room');

        $otherRoom = $this->createRoom('C-02');
        $updateResponse = $this->from(route('rooms.index'))->put(route('rooms.update', $otherRoom), [
            'number' => $existingRoom->number,
            'room_type' => 'regular',
            'default_rent' => 1000000,
            'form_action' => 'update_room',
            'room_id' => $otherRoom->id,
        ]);

        $updateResponse->assertSessionHasErrors('number')
            ->assertSessionHas('_old_input.form_action', 'update_room');
        $this->assertSame('C-02', $otherRoom->fresh()->number);
    }

    public function test_room_creation_rejects_properties_owned_by_another_user(): void
    {
        $otherOwner = User::factory()->create();
        $otherProperty = Property::create([
            'user_id' => $otherOwner->id,
            'name' => 'Kos Milik Orang Lain',
            'utilities_mode' => 'included',
            'bill_creation_days' => 5,
            'is_active' => true,
        ]);

        $response = $this->actingAs($this->owner)
            ->from(route('rooms.index'))
            ->post(route('rooms.store'), [
                'property_id' => $otherProperty->id,
                'number' => 'B-01',
                'room_type' => 'regular',
                'default_rent' => 1000000,
                'form_action' => 'create_room',
            ]);

        $response->assertSessionHasErrors('property_id');
        $this->assertDatabaseMissing('rooms', [
            'property_id' => $otherProperty->id,
            'number' => 'B-01',
        ]);
    }

    public function test_owner_can_view_and_move_an_active_tenancy_to_another_room(): void
    {
        $occupiedRoom = $this->createRoom('A-01', 'occupied');
        $emptyRoom = $this->createRoom('A-02');
        $tenancy = $this->createTenancy($occupiedRoom);

        $this->actingAs($this->owner)
            ->get(route('tenancies.show', $tenancy))
            ->assertOk()
            ->assertSee('Pindah kamar')
            ->assertSee('<dialog id="moveRoomModal"', false)
            ->assertSee('function openModal', false);

        $response = $this->actingAs($this->owner)
            ->from(route('tenancies.show', $tenancy))
            ->post(route('tenancies.move', $tenancy), [
                'new_room_id' => $emptyRoom->id,
                'form_action' => 'move_room',
            ]);

        $response->assertSessionHasNoErrors()
            ->assertSessionHas('toast_success');
        $this->assertSame($emptyRoom->id, $tenancy->fresh()->room_id);
        $this->assertSame('empty', $occupiedRoom->fresh()->status);
        $this->assertSame('occupied', $emptyRoom->fresh()->status);
    }

    public function test_tenancy_cannot_be_moved_to_another_owners_room(): void
    {
        $occupiedRoom = $this->createRoom('A-03', 'occupied');
        $tenancy = $this->createTenancy($occupiedRoom);
        $otherOwner = User::factory()->create();
        $otherProperty = Property::create([
            'user_id' => $otherOwner->id,
            'name' => 'Kos Lain',
            'utilities_mode' => 'included',
            'bill_creation_days' => 5,
            'is_active' => true,
        ]);
        $foreignRoom = Room::create([
            'property_id' => $otherProperty->id,
            'number' => 'B-01',
            'room_type' => 'regular',
            'default_rent' => 850000,
            'status' => 'empty',
            'is_active' => true,
        ]);

        $response = $this->actingAs($this->owner)
            ->from(route('tenancies.show', $tenancy))
            ->post(route('tenancies.move', $tenancy), [
                'new_room_id' => $foreignRoom->id,
                'form_action' => 'move_room',
            ]);

        $response->assertSessionHasErrors('new_room_id');
        $this->assertSame($occupiedRoom->id, $tenancy->fresh()->room_id);
        $this->assertSame('empty', $foreignRoom->fresh()->status);
    }

    public function test_owner_can_upload_replace_and_remove_room_photo_and_fallback_to_spec_default(): void
    {
        Storage::fake('public');
        $this->actingAs($this->owner);

        // 1. Create room without custom photo -> uses specification default photo
        $this->post(route('rooms.store'), [
            'property_id' => $this->property->id,
            'number' => 'F-01',
            'room_type' => 'economical',
            'form_action' => 'create_room',
        ])->assertSessionHasNoErrors();

        $roomDefault = Room::where('property_id', $this->property->id)->where('number', 'F-01')->firstOrFail();
        $this->assertNull($roomDefault->photo_path);
        $this->assertStringContainsString('images/rooms/economical.jpg', (string) $roomDefault->photoUrl());

        // 2. Reject non-image upload
        $this->from(route('rooms.index'))->post(route('rooms.store'), [
            'property_id' => $this->property->id,
            'number' => 'F-02',
            'room_type' => 'regular',
            'photo' => UploadedFile::fake()->create('dokumen.pdf', 100, 'application/pdf'),
        ])->assertSessionHasErrors('photo');

        // 3. Create room with custom photo
        $firstPhoto = UploadedFile::fake()->image('kamar-reguler.jpg', 800, 450);
        $this->post(route('rooms.store'), [
            'property_id' => $this->property->id,
            'number' => 'F-02',
            'room_type' => 'regular',
            'photo' => $firstPhoto,
        ])->assertSessionHasNoErrors();

        $roomCustom = Room::where('property_id', $this->property->id)->where('number', 'F-02')->firstOrFail();
        $firstPath = $roomCustom->photo_path;
        $this->assertNotNull($firstPath);
        Storage::disk('public')->assertExists($firstPath);

        // 4. Replace custom photo on update -> old file deleted
        $secondPhoto = UploadedFile::fake()->image('kamar-eksklusif.png', 800, 450);
        $this->put(route('rooms.update', $roomCustom), [
            'number' => 'F-02',
            'room_type' => 'exclusive',
            'photo' => $secondPhoto,
        ])->assertSessionHasNoErrors();

        $roomCustom->refresh();
        $secondPath = $roomCustom->photo_path;
        $this->assertNotNull($secondPath);
        $this->assertNotSame($firstPath, $secondPath);
        Storage::disk('public')->assertMissing($firstPath);
        Storage::disk('public')->assertExists($secondPath);

        // 5. Remove custom photo -> reverts to exclusive default photo
        $this->put(route('rooms.update', $roomCustom), [
            'number' => 'F-02',
            'room_type' => 'exclusive',
            'remove_photo' => '1',
        ])->assertSessionHasNoErrors();

        $roomCustom->refresh();
        $this->assertNull($roomCustom->photo_path);
        Storage::disk('public')->assertMissing($secondPath);
        $this->assertStringContainsString('images/rooms/exclusive.jpg', (string) $roomCustom->photoUrl());
    }

    private function createRoom(string $number, string $status = 'empty'): Room
    {
        return Room::create([
            'property_id' => $this->property->id,
            'number' => $number,
            'room_type' => 'regular',
            'default_rent' => 850000,
            'status' => $status,
            'is_active' => true,
        ]);
    }

    private function createTenancy(Room $room): Tenancy
    {
        $tenant = Tenant::create([
            'name' => 'Penghuni Uji',
            'whatsapp_number' => '6281234567890',
        ]);

        return Tenancy::create([
            'room_id' => $room->id,
            'tenant_id' => $tenant->id,
            'start_date' => '2026-11-01',
            'rent_amount' => 1000000,
            'due_day' => 1,
            'status' => 'active',
        ]);
    }
}
