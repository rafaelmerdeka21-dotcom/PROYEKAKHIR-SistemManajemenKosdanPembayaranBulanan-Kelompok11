<?php

namespace Tests\Feature\Auth;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AuthenticationTest extends TestCase
{
    use RefreshDatabase;

    public function test_login_screen_can_be_rendered(): void
    {
        $response = $this->get('/login');

        $response->assertOk()
            ->assertSee('Email akun')
            ->assertSee('Pemilik, petugas, dan penghuni')
            ->assertSee('Buat akun Penghuni')
            ->assertSee('Area akun')
            ->assertSee('images/logo.png', false)
            ->assertSee('visibility_off', false)
            ->assertSee('aria-pressed', false);
    }

    public function test_resident_registration_screen_uses_the_kosku_logo(): void
    {
        $this->get('/register')
            ->assertOk()
            ->assertSee('images/logo.png', false);
    }

    public function test_profile_screen_uses_the_kosku_layout(): void
    {
        $response = $this->actingAs(User::factory()->create())->get('/profile');

        $response->assertOk()
            ->assertSee('<title>Profil Pemilik - KosKu</title>', false)
            ->assertSee('Informasi profil')
            ->assertSee('Ganti kata sandi');
    }

    public function test_users_can_authenticate_using_the_login_screen(): void
    {
        $user = User::factory()->create();

        $response = $this->post('/login', [
            'email' => $user->email,
            'password' => 'password',
        ]);

        $this->assertAuthenticated();
        $response->assertRedirect(route('dashboard', absolute: false));
    }

    public function test_resident_accounts_can_sign_in_to_their_portal(): void
    {
        $resident = User::factory()->create(['role' => 'resident']);

        $response = $this->post('/login', [
            'email' => $resident->email,
            'password' => 'password',
        ]);

        $this->assertAuthenticatedAs($resident);
        $response->assertRedirect(route('resident.account', absolute: false));
    }

    public function test_unverified_resident_sign_in_redirects_to_the_resident_portal(): void
    {
        $resident = User::factory()->unverified()->create(['role' => 'resident']);

        $response = $this->post('/login', [
            'email' => $resident->email,
            'password' => 'password',
        ]);

        $this->assertAuthenticatedAs($resident);
        $response->assertRedirect(route('resident.account', absolute: false));
    }

    public function test_users_can_not_authenticate_with_invalid_password(): void
    {
        $user = User::factory()->create();

        $this->from('/login')
            ->post('/login', [
                'email' => $user->email,
                'password' => 'wrong-password',
            ])
            ->assertRedirect('/login');

        $this->assertGuest();

        $this->get('/login')
            ->assertSee('Email atau kata sandi yang dimasukkan tidak sesuai.');
    }

    public function test_users_can_logout(): void
    {
        $user = User::factory()->create();

        $response = $this->actingAs($user)->post('/logout');

        $this->assertGuest();
        $response->assertRedirect(route('login'));
    }
}
