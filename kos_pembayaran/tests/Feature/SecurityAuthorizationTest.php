<?php

namespace Tests\Feature;

use App\Models\Invoice;
use App\Models\Property;
use App\Models\Room;
use App\Models\Tenancy;
use App\Models\Tenant;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Route;
use Tests\TestCase;

class SecurityAuthorizationTest extends TestCase
{
    use RefreshDatabase;

    public function test_xss_payload_is_escaped_in_blade_views(): void
    {
        $owner = User::factory()->create(['role' => 'owner']);
        $property = Property::factory()->create([
            'user_id' => $owner->id,
            'name' => '<script>alert("XSS-PROP")</script>',
        ]);
        $room = Room::create([
            'property_id' => $property->id,
            'number' => '<script>alert("XSS-ROOM")</script>',
            'room_type' => 'regular',
            'default_rent' => 850000,
            'status' => 'empty',
            'is_active' => true,
        ]);

        $response = $this->actingAs($owner)->get(route('rooms.index'));

        $response->assertOk()
            ->assertDontSee('<script>alert("XSS-PROP")</script>', false)
            ->assertDontSee('<script>alert("XSS-ROOM")</script>', false)
            ->assertSee('&lt;script&gt;alert(&quot;XSS-PROP&quot;)&lt;/script&gt;', false)
            ->assertSee('&lt;script&gt;alert(&quot;XSS-ROOM&quot;)&lt;/script&gt;', false);

        $this->assertNotNull($room->id);
    }

    public function test_sql_injection_payload_in_search_does_not_leak_other_owners_data(): void
    {
        $ownerA = User::factory()->create(['role' => 'owner']);
        $ownerB = User::factory()->create(['role' => 'owner']);

        $propertyA = Property::factory()->create(['user_id' => $ownerA->id]);
        $propertyB = Property::factory()->create(['user_id' => $ownerB->id]);

        Room::create([
            'property_id' => $propertyA->id,
            'number' => 'A-101',
            'room_type' => 'regular',
            'default_rent' => 850000,
            'status' => 'empty',
            'is_active' => true,
        ]);
        Room::create([
            'property_id' => $propertyB->id,
            'number' => 'SECRET-B-999',
            'room_type' => 'regular',
            'default_rent' => 850000,
            'status' => 'empty',
            'is_active' => true,
        ]);

        $sqliPayload = "' OR '1'='1";

        $this->actingAs($ownerA)
            ->get(route('dashboard', ['search' => $sqliPayload]))
            ->assertOk()
            ->assertDontSee('SECRET-B-999');

        $tokenA = $ownerA->createToken('test')->plainTextToken;

        $this->withHeader('Authorization', 'Bearer '.$tokenA)
            ->getJson('/api/v1/rooms?search='.urlencode($sqliPayload))
            ->assertOk()
            ->assertJsonCount(0, 'data');
    }

    public function test_idor_on_property_settings_and_templates_is_blocked(): void
    {
        $ownerA = User::factory()->create(['role' => 'owner']);
        $ownerB = User::factory()->create(['role' => 'owner']);
        Property::factory()->create(['user_id' => $ownerA->id]);
        $propertyB = Property::factory()->create([
            'user_id' => $ownerB->id,
            'name' => 'Kos Asli B',
        ]);

        $this->actingAs($ownerA)
            ->put(route('settings.property.update', $propertyB), [
                'name' => 'Kos Dibajak',
                'timezone' => 'Asia/Jakarta',
                'utilities_mode' => 'included',
                'bill_creation_days' => 5,
            ])
            ->assertForbidden();

        $this->actingAs($ownerA)
            ->post(route('settings.templates.update'), [
                'property_id' => $propertyB->id,
                'templates' => ['new_invoice' => 'Template Dibajak'],
            ])
            ->assertForbidden();

        $this->assertSame('Kos Asli B', $propertyB->fresh()->name);
    }

    public function test_idor_on_perlu_ditagih_reports_and_rooms_is_blocked_even_without_owned_properties(): void
    {
        $ownerWithoutProperty = User::factory()->create(['role' => 'owner']);
        $ownerB = User::factory()->create(['role' => 'owner']);

        $propertyB = Property::factory()->create(['user_id' => $ownerB->id, 'name' => 'Kos Rahasia B']);
        $roomB = Room::create([
            'property_id' => $propertyB->id,
            'number' => 'B-777',
            'room_type' => 'regular',
            'default_rent' => 1000000,
            'status' => 'occupied',
            'is_active' => true,
        ]);
        $tenantB = Tenant::create([
            'name' => 'Penghuni Rahasia B',
            'whatsapp_number' => '081234567890',
        ]);
        $tenancyB = Tenancy::create([
            'room_id' => $roomB->id,
            'tenant_id' => $tenantB->id,
            'start_date' => now()->subMonth()->toDateString(),
            'rent_amount' => 1000000,
            'due_day' => 5,
            'status' => 'active',
        ]);
        $invoiceB = Invoice::create([
            'tenancy_id' => $tenancyB->id,
            'period' => now()->format('Y-m'),
            'issue_date' => now()->startOfMonth()->toDateString(),
            'due_date' => now()->subDay()->toDateString(),
            'status' => 'overdue',
            'total' => 1000000,
            'is_handled' => false,
        ]);

        // Index pages must not leak Owner B's records when Owner A has no properties
        $this->actingAs($ownerWithoutProperty)
            ->get(route('perlu_ditagih.index'))
            ->assertOk()
            ->assertDontSee('Penghuni Rahasia B')
            ->assertDontSee('B-777');

        $this->actingAs($ownerWithoutProperty)
            ->get(route('reports.index'))
            ->assertOk()
            ->assertDontSee('Penghuni Rahasia B');

        $csvResponse = $this->actingAs($ownerWithoutProperty)
            ->get(route('reports.export_csv'));
        $csvResponse->assertOk();
        $this->assertStringNotContainsString('Penghuni Rahasia B', $csvResponse->getContent());

        $this->actingAs($ownerWithoutProperty)
            ->get(route('rooms.index'))
            ->assertOk()
            ->assertDontSee('B-777');

        // Direct object actions on Owner B's invoice/room/tenancy must return 403
        $this->actingAs($ownerWithoutProperty)
            ->get(route('perlu_ditagih.send', $invoiceB))
            ->assertForbidden();

        $this->actingAs($ownerWithoutProperty)
            ->post(route('perlu_ditagih.mark', $invoiceB))
            ->assertForbidden();

        $this->assertFalse((bool) $invoiceB->fresh()->is_handled);

        $this->actingAs($ownerWithoutProperty)
            ->put(route('rooms.update', $roomB), [
                'number' => 'HACKED',
                'room_type' => 'regular',
            ])
            ->assertForbidden();

        $this->actingAs($ownerWithoutProperty)
            ->delete(route('rooms.destroy', $roomB))
            ->assertForbidden();

        $this->actingAs($ownerWithoutProperty)
            ->post(route('rooms.store'), [
                'property_id' => $propertyB->id,
                'number' => 'B-888',
                'room_type' => 'regular',
            ])
            ->assertSessionHasErrors('property_id');

        $this->actingAs($ownerWithoutProperty)
            ->get(route('tenancies.show', $tenancyB))
            ->assertForbidden();
    }

    public function test_bfla_blocks_residents_staff_and_guests_from_restricted_routes(): void
    {
        $owner = User::factory()->create(['role' => 'owner']);
        $property = Property::factory()->create(['user_id' => $owner->id]);
        $resident = User::factory()->create(['role' => 'resident']);
        $staff = User::factory()->create(['role' => 'staff']);
        $staff->assignedProperties()->attach($property->id, [
            'assigned_by_user_id' => $owner->id,
            'assigned_at' => now(),
        ]);

        // Guest redirected to login on web, 401 on API
        $this->get(route('dashboard'))->assertRedirect(route('login'));
        $this->get(route('rooms.index'))->assertRedirect(route('login'));
        $this->getJson('/api/v1/rooms')->assertUnauthorized();

        // Resident blocked (403) from owner/staff web & API endpoints
        $this->actingAs($resident)->get(route('dashboard'))->assertForbidden();
        $this->actingAs($resident)->get(route('rooms.index'))->assertForbidden();
        $this->actingAs($resident)->get(route('reports.index'))->assertForbidden();
        $this->actingAs($resident)->get(route('perlu_ditagih.index'))->assertForbidden();
        $this->actingAs($resident)->get(route('settings.index'))->assertForbidden();

        $residentToken = $resident->createToken('test')->plainTextToken;
        $this->withHeader('Authorization', 'Bearer '.$residentToken)
            ->getJson('/api/v1/rooms')
            ->assertForbidden();

        // Staff blocked (403) from owner-only endpoints (can:kelola-kos + role:owner)
        $this->actingAs($staff)->get(route('rooms.index'))->assertForbidden();
        $this->actingAs($staff)->get(route('reports.index'))->assertForbidden();
        $this->actingAs($staff)->get(route('perlu_ditagih.index'))->assertForbidden();
        $this->actingAs($staff)->get(route('settings.index'))->assertForbidden();
        $this->actingAs($staff)->get(route('staff.index'))->assertForbidden();
    }

    public function test_security_configuration_has_no_demo_routes_and_ignores_env(): void
    {
        $demoRoutes = collect(Route::getRoutes()->getRoutes())
            ->filter(fn ($route) => str_starts_with($route->uri(), 'demo/'));

        $this->assertCount(0, $demoRoutes);

        $gitignore = file_get_contents(base_path('.gitignore'));
        $this->assertIsString($gitignore);
        $this->assertStringContainsString('.env', $gitignore);
    }
}
