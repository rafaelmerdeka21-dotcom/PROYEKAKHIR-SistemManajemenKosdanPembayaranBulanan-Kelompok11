<?php

namespace Tests\Feature;

use Tests\TestCase;

class PublicLandingTest extends TestCase
{
    public function test_landing_page_is_public_and_links_to_account_entry_points(): void
    {
        $this->get(route('home'))
            ->assertOk()
            ->assertSee('Urus kos, lebih teratur.')
            ->assertSee('Pengumuman KosKu')
            ->assertSee('images/kosku-hero.jpg', false)
            ->assertSee('fetchpriority="high"', false)
            ->assertSee('data-theme-toggle', false)
            ->assertSee('brand-logo', false)
            ->assertSee('aria-label="Tautan footer"', false)
            ->assertSee('© '.now()->year.' KosKu')
            ->assertDontSee('Jatuh tempo tagihan')
            ->assertSee(route('login'), false)
            ->assertSee(route('register'), false);
    }

    public function test_management_dashboard_remains_protected_after_root_becomes_public(): void
    {
        $this->get(route('dashboard'))
            ->assertRedirect(route('login'));
    }
}
