<?php

namespace Tests\Feature\Auth;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

class RegistrationTest extends TestCase
{
    use RefreshDatabase;

    public function test_resident_registration_screen_can_be_rendered(): void
    {
        $response = $this->get('/register');

        $response->assertOk()
            ->assertSee('Buat akun Penghuni')
            ->assertSee('name="email"', false)
            ->assertSee('autocomplete="new-password"', false)
            ->assertSee('langsung buka dashboard');
    }

    public function test_public_registration_creates_only_a_resident_account(): void
    {
        Notification::fake();

        $response = $this->post('/register', [
            'name' => 'Penghuni Baru',
            'email' => 'PENGHUNI@example.com',
            'password' => 'password123',
            'role' => 'owner',
        ]);

        $resident = User::query()->where('email', 'penghuni@example.com')->firstOrFail();

        $response->assertRedirect(route('resident.account', absolute: false));
        $this->assertAuthenticatedAs($resident);
        $this->assertSame('resident', $resident->role);
        $this->assertTrue(Hash::check('password123', $resident->password));
        $this->assertFalse($resident->hasVerifiedEmail());
        $this->assertDatabaseMissing('users', ['email' => 'penghuni@example.com', 'role' => 'owner']);
        Notification::assertNothingSent();

        $this->assertSame('/penghuni/dashboard', route('resident.account', absolute: false));

        $this->actingAs($resident)
            ->get(route('resident.account'))
            ->assertOk()
            ->assertSee('Dashboard penghuni')
            ->assertSee('Status hunian')
            ->assertDontSee('Hubungi pemilik kos');
    }
}
