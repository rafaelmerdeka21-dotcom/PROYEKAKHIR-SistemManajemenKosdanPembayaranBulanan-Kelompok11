<?php

namespace Tests\Feature;

use App\Models\Property;
use App\Models\StaffInvitation;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class StaffInvitationTest extends TestCase
{
    use RefreshDatabase;

    public function test_owner_can_create_more_than_one_staff_invitation(): void
    {
        $owner = User::factory()->create(['role' => 'owner']);
        $property = Property::factory()->create(['user_id' => $owner->id]);

        $this->actingAs($owner)
            ->post(route('staff.invite'), [
                'name' => 'Petugas Pertama',
                'email' => 'staff-one@example.com',
                'property_ids' => [$property->id],
            ])
            ->assertRedirect(route('staff.index'))
            ->assertSessionHas('invitation_url');

        $invitationPath = parse_url((string) session('invitation_url'), PHP_URL_PATH);
        $this->get((string) $invitationPath)->assertOk();
        $this->post((string) $invitationPath, [
            'name' => 'Petugas Pertama',
            'password' => 'password123',
            'password_confirmation' => 'password123',
        ])->assertRedirect(route('dashboard'));
        $this->assertAuthenticatedAs(User::query()->where('email', 'staff-one@example.com')->firstOrFail());

        $this->post(route('logout'))->assertRedirect(route('login'));

        $this->actingAs($owner)
            ->post(route('staff.invite'), [
                'name' => 'Petugas Kedua',
                'email' => 'staff-two@example.com',
                'property_ids' => [$property->id],
            ])
            ->assertRedirect(route('staff.index'));

        $this->actingAs($owner)
            ->from(route('staff.index'))
            ->post(route('staff.invite'), [
                'name' => 'Petugas Ketiga',
                'email' => 'staff-three@example.com',
                'property_ids' => [$property->id],
            ])
            ->assertRedirect(route('staff.index'))
            ->assertSessionHasErrors(['staff']);

        $this->assertSame(2, StaffInvitation::query()->where('invited_by_user_id', $owner->id)->count());
    }

    public function test_owner_cannot_manage_another_owners_staff_account(): void
    {
        $firstOwner = User::factory()->create(['role' => 'owner']);
        $secondOwner = User::factory()->create(['role' => 'owner']);
        $firstProperty = Property::factory()->create(['user_id' => $firstOwner->id]);
        Property::factory()->create(['user_id' => $secondOwner->id]);
        $staff = User::factory()->create(['role' => 'staff']);

        DB::table('staff_property_assignments')->insert([
            'user_id' => $staff->id,
            'property_id' => $firstProperty->id,
            'assigned_by_user_id' => $firstOwner->id,
            'assigned_at' => now(),
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $this->actingAs($secondOwner)
            ->get(route('staff.index'))
            ->assertOk()
            ->assertDontSee($staff->email);

        $this->actingAs($secondOwner)
            ->put(route('staff.password.update', $staff), [
                'password' => 'attacker-password',
                'password_confirmation' => 'attacker-password',
            ])
            ->assertNotFound();

        $this->assertFalse(Hash::check('attacker-password', $staff->fresh()->password));
    }

    public function test_invalid_invitation_keeps_the_invitation_dialog_open_for_correction(): void
    {
        $owner = User::factory()->create(['role' => 'owner']);

        $this->actingAs($owner)
            ->from(route('staff.index'))
            ->post(route('staff.invite'), [
                'form_action' => 'invite_staff',
                'name' => 'Petugas Baru',
                'email' => 'staff@example.com',
                'property_ids' => [],
            ])
            ->assertRedirect(route('staff.index'));

        $this->actingAs($owner)
            ->get(route('staff.index'))
            ->assertOk()
            ->assertSee('Pilih setidaknya satu properti untuk petugas.')
            ->assertSee('invitationDialog?.showModal()', false);
    }
}
