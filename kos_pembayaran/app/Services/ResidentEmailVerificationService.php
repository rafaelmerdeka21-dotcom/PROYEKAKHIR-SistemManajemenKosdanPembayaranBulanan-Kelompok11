<?php

namespace App\Services;

use App\Models\ResidentEmailVerification;
use App\Models\User;
use App\Notifications\ResidentVerificationCodeNotification;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

class ResidentEmailVerificationService
{
    public function sendCode(User $resident): bool
    {
        if (! $resident->isResident() || $resident->hasVerifiedEmail()) {
            return false;
        }

        $code = str_pad((string) random_int(0, 999999), 6, '0', STR_PAD_LEFT);
        $sent = DB::transaction(function () use ($resident, $code): bool {
            User::query()->whereKey($resident->getKey())->lockForUpdate()->firstOrFail();

            $existingCode = ResidentEmailVerification::query()
                ->where('user_id', $resident->id)
                ->lockForUpdate()
                ->first();

            if ($existingCode && $existingCode->sent_at->isAfter(now()->subMinute())) {
                return false;
            }

            ResidentEmailVerification::query()->updateOrCreate(
                ['user_id' => $resident->id],
                [
                    'code_hash' => Hash::make($code),
                    'attempts' => 0,
                    'expires_at' => now()->addMinutes(10),
                    'sent_at' => now(),
                ],
            );

            return true;
        });

        if (! $sent) {
            return false;
        }

        $resident->notify(new ResidentVerificationCodeNotification($code));

        return true;
    }
}
