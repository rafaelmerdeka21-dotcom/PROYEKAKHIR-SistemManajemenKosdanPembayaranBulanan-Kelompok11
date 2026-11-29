<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\ResidentEmailVerification;
use App\Models\User;
use Illuminate\Auth\Events\Verified;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;

class ResidentEmailVerificationController extends Controller
{
    public function verify(Request $request): RedirectResponse
    {
        $resident = $request->user();
        abort_unless($resident instanceof User && $resident->isResident(), 403);

        if ($resident->hasVerifiedEmail()) {
            return redirect()->route('resident.account');
        }

        $validated = $request->validate([
            'code' => ['required', 'string', 'regex:/^\d{6}$/'],
        ], [
            'code.required' => 'Kode OTP wajib diisi.',
            'code.regex' => 'Masukkan kode OTP 6 angka.',
        ]);

        $result = DB::transaction(function () use ($resident, $validated): string {
            $verification = ResidentEmailVerification::query()
                ->where('user_id', $resident->id)
                ->lockForUpdate()
                ->first();

            if (! $verification) {
                return 'missing';
            }

            if ($verification->expires_at->isPast()) {
                $verification->delete();

                return 'expired';
            }

            if ($verification->attempts >= 5) {
                return 'locked';
            }

            $verification->attempts++;
            $verification->save();

            if (! Hash::check($validated['code'], $verification->code_hash)) {
                return 'invalid';
            }

            $resident->markEmailAsVerified();
            $verification->delete();

            return 'verified';
        });

        if ($result === 'verified') {
            event(new Verified($resident));

            return redirect()->route('resident.account')
                ->with('toast_success', 'Email berhasil diverifikasi. Akun Anda sudah siap digunakan.');
        }

        $message = match ($result) {
            'expired' => 'Kode OTP sudah kedaluwarsa. Minta kode baru untuk melanjutkan.',
            'locked' => 'Batas percobaan kode OTP tercapai. Minta kode baru untuk melanjutkan.',
            'missing' => 'Kode OTP tidak tersedia. Minta kode baru untuk melanjutkan.',
            default => 'Kode OTP tidak sesuai. Periksa kembali kode yang Anda masukkan.',
        };

        throw ValidationException::withMessages(['code' => $message]);
    }
}
