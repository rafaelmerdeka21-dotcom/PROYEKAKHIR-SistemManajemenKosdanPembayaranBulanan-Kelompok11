<?php

namespace Tests\Feature;

use App\Models\Invoice;
use App\Models\Property;
use App\Models\Room;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AcademicModulesTest extends TestCase
{
    use RefreshDatabase;

    protected User $ownerA;

    protected User $ownerB;

    protected Property $propertyA;

    protected Property $propertyB;

    protected Room $roomA;

    protected Room $roomB;

    protected function setUp(): void
    {
        parent::setUp();

        $this->ownerA = User::factory()->create([
            'email' => 'owner.a@kosku.id',
            'role' => 'owner',
        ]);

        $this->ownerB = User::factory()->create([
            'email' => 'owner.b@kosku.id',
            'role' => 'owner',
        ]);

        $this->propertyA = Property::create([
            'user_id' => $this->ownerA->id,
            'name' => 'Kos Melati A',
            'utilities_mode' => 'included',
            'bill_creation_days' => 5,
            'is_active' => true,
        ]);

        $this->propertyB = Property::create([
            'user_id' => $this->ownerB->id,
            'name' => 'Kos Mawar B',
            'utilities_mode' => 'included',
            'bill_creation_days' => 5,
            'is_active' => true,
        ]);

        $this->roomA = Room::create([
            'property_id' => $this->propertyA->id,
            'number' => '101',
            'default_rent' => 1000000,
            'status' => 'empty',
            'is_active' => true,
        ]);

        $this->roomB = Room::create([
            'property_id' => $this->propertyB->id,
            'number' => '201',
            'default_rent' => 1500000,
            'status' => 'empty',
            'is_active' => true,
        ]);
    }

    /**
     * Modul 4: Test API Login & Bearer Token Authentication (Sanctum)
     */
    public function test_api_login_generates_sanctum_bearer_token(): void
    {
        $response = $this->postJson('/api/v1/login', [
            'email' => 'owner.a@kosku.id',
            'password' => 'password', // Default factory password
        ]);

        $response->assertStatus(200)
            ->assertJsonStructure([
                'status',
                'message',
                'data' => [
                    'user' => ['id', 'name', 'email', 'role'],
                    'token',
                    'token_type',
                ],
            ]);

        $token = $response->json('data.token');

        // Test authenticated endpoint with Bearer token
        $meResponse = $this->withHeader('Authorization', 'Bearer '.$token)
            ->getJson('/api/v1/me');

        $meResponse->assertStatus(200)
            ->assertJsonPath('data.email', 'owner.a@kosku.id');

        // Test API Logout
        $logoutResponse = $this->withHeader('Authorization', 'Bearer '.$token)
            ->postJson('/api/v1/logout');

        $logoutResponse->assertStatus(200);
    }

    /**
     * Modul 4: Test API CRUD Rooms & Status Codes (200, 201, 204, 422)
     */
    public function test_api_rooms_crud_endpoints(): void
    {
        $token = $this->ownerA->createToken('test')->plainTextToken;

        // 1. GET /api/v1/rooms
        $listResponse = $this->withHeader('Authorization', 'Bearer '.$token)
            ->getJson('/api/v1/rooms');

        $listResponse->assertStatus(200)
            ->assertJsonPath('data.0.number', '101');

        // 2. POST /api/v1/rooms (Validation Failure 422)
        $invalidResponse = $this->withHeader('Authorization', 'Bearer '.$token)
            ->postJson('/api/v1/rooms', [
                'number' => '',
            ]);

        $invalidResponse->assertStatus(422);

        // 3. POST /api/v1/rooms (Success 201 Created)
        $createResponse = $this->withHeader('Authorization', 'Bearer '.$token)
            ->postJson('/api/v1/rooms', [
                'property_id' => $this->propertyA->id,
                'number' => '102',
                'room_type' => 'economical',
                'default_rent' => 1200000,
            ]);

        $createResponse->assertStatus(201)
            ->assertJsonPath('data.number', '102')
            ->assertJsonPath('data.room_type', 'economical')
            ->assertJsonPath('data.default_rent', 500000);

        $newRoomId = $createResponse->json('data.id');

        // 4. PUT /api/v1/rooms/{id} (Success 200 OK)
        $updateResponse = $this->withHeader('Authorization', 'Bearer '.$token)
            ->putJson("/api/v1/rooms/{$newRoomId}", [
                'number' => '102-B',
                'room_type' => 'regular',
                'default_rent' => 1300000,
            ]);

        $updateResponse->assertStatus(200)
            ->assertJsonPath('data.number', '102-B')
            ->assertJsonPath('data.default_rent', 850000);

        // 5. DELETE /api/v1/rooms/{id} (Success 204 No Content)
        $deleteResponse = $this->withHeader('Authorization', 'Bearer '.$token)
            ->deleteJson("/api/v1/rooms/{$newRoomId}");

        $deleteResponse->assertStatus(204);
    }

    /**
     * Modul 6: Test IDOR / BOLA Prevention (Owner A cannot access or update Room B)
     */
    public function test_idor_policy_blocks_unauthorized_access_to_other_property_room(): void
    {
        $tokenA = $this->ownerA->createToken('test')->plainTextToken;

        // Owner A tries to view Room B
        $response = $this->withHeader('Authorization', 'Bearer '.$tokenA)
            ->getJson("/api/v1/rooms/{$this->roomB->id}");

        $response->assertStatus(403); // Forbidden!

        // Owner A tries to update Room B
        $updateResponse = $this->withHeader('Authorization', 'Bearer '.$tokenA)
            ->putJson("/api/v1/rooms/{$this->roomB->id}", [
                'number' => 'HACKED',
                'default_rent' => 999999,
            ]);

        $updateResponse->assertStatus(403);
    }

    /**
     * Modul 2: Test Query Scopes on Room & Invoice
     */
    public function test_eloquent_query_scopes(): void
    {
        $this->assertEquals(2, Room::aktif()->count());
        $this->assertEquals(2, Room::kosong()->count());
        $this->assertEquals(0, Room::terisi()->count());

        $this->roomA->status = 'occupied';
        $this->roomA->save();

        $this->assertEquals(1, Room::terisi()->count());
        $this->assertEquals(1, Room::kosong()->count());
    }
}
