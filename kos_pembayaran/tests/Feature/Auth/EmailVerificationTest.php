<?php

namespace Tests\Feature\Auth;

use App\Models\ResidentEmailVerification;
use App\Models\User;
use App\Notifications\ResidentVerificationCodeNotification;
use Illuminate\Auth\Events\Verified;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

class EmailVerificationTest extends TestCase
{
    use RefreshDatabase;

    public function test_email_verification_screen_can_be_rendered(): void
    {
        $resident = User::factory()->unverified()->create(['role' => 'resident']);
        $this->createVerificationCode($resident, '012345');

        $this->actingAs($resident)
            ->get('/verify-email')
            ->assertOk()
            ->assertSee('Verifikasi email Penghuni')
            ->assertSee('Kode OTP')
            ->assertSee('autocomplete="one-time-code"', false);
    }

    public function test_resident_can_verify_email_with_a_valid_otp(): void
    {
        $resident = User::factory()->unverified()->create(['role' => 'resident']);
        $this->createVerificationCode($resident, '012345');
        Event::fake();

        $response = $this->actingAs($resident)->post(route('verification.verify'), [
            'code' => '012345',
        ]);

        Event::assertDispatched(Verified::class);
        $this->assertTrue($resident->fresh()->hasVerifiedEmail());
        $response->assertRedirect(route('resident.account'))
            ->assertSessionHas('toast_success');
        $this->assertDatabaseMissing('resident_email_verifications', ['user_id' => $resident->id]);
    }

    public function test_invalid_otp_does_not_verify_email_and_increments_attempts(): void
    {
        $resident = User::factory()->unverified()->create(['role' => 'resident']);
        $this->createVerificationCode($resident, '123456');

        $this->actingAs($resident)
            ->post(route('verification.verify'), ['code' => '654321'])
            ->assertSessionHasErrors('code');

        $this->assertSame(1, $resident->emailVerificationCode()->value('attempts'));
        $this->assertFalse($resident->fresh()->hasVerifiedEmail());
    }

    public function test_expired_otp_is_removed_and_cannot_verify_email(): void
    {
        $resident = User::factory()->unverified()->create(['role' => 'resident']);
        $this->createVerificationCode($resident, '123456', now()->subSecond());

        $this->actingAs($resident)
            ->post(route('verification.verify'), ['code' => '123456'])
            ->assertSessionHasErrors('code');

        $this->assertDatabaseMissing('resident_email_verifications', ['user_id' => $resident->id]);
        $this->assertFalse($resident->fresh()->hasVerifiedEmail());
    }

    public function test_otp_is_locked_after_five_incorrect_attempts(): void
    {
        $resident = User::factory()->unverified()->create(['role' => 'resident']);
        $this->createVerificationCode($resident, '123456');
        $this->actingAs($resident);

        for ($attempt = 0; $attempt < 5; $attempt++) {
            $this->post(route('verification.verify'), ['code' => '654321'])
                ->assertSessionHasErrors('code');
        }

        $this->post(route('verification.verify'), ['code' => '123456'])
            ->assertSessionHasErrors('code');

        $this->assertSame(5, $resident->emailVerificationCode()->value('attempts'));
        $this->assertFalse($resident->fresh()->hasVerifiedEmail());
    }

    public function test_resident_can_resend_an_otp_after_the_cooldown(): void
    {
        Notification::fake();
        $resident = User::factory()->unverified()->create(['role' => 'resident']);
        $verification = $this->createVerificationCode($resident, '123456');
        $originalHash = $verification->code_hash;
        $verification->update(['sent_at' => now()->subMinute()->subSecond()]);

        $this->actingAs($resident)
            ->from(route('verification.notice'))
            ->post(route('verification.send'))
            ->assertRedirect(route('verification.notice'))
            ->assertSessionHas('status', 'verification-code-sent');

        Notification::assertSentTo($resident, ResidentVerificationCodeNotification::class);
        $this->assertNotSame($originalHash, $resident->fresh()->emailVerificationCode->code_hash);

        $this->from(route('verification.notice'))
            ->post(route('verification.send'))
            ->assertSessionHas('status', 'verification-code-wait');
    }

    private function createVerificationCode(User $resident, string $code, ?Carbon $expiresAt = null): ResidentEmailVerification
    {
        return ResidentEmailVerification::create([
            'user_id' => $resident->id,
            'code_hash' => Hash::make($code),
            'attempts' => 0,
            'expires_at' => $expiresAt ?? now()->addMinutes(10),
            'sent_at' => now()->subMinute()->subSecond(),
        ]);
    }
}
