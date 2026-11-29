<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Services\ResidentEmailVerificationService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class EmailVerificationPromptController extends Controller
{
    public function __construct(private ResidentEmailVerificationService $verificationService)
    {
    }

    /**
     * Display the email verification prompt.
     */
    public function __invoke(Request $request): RedirectResponse|View
    {
        $resident = $request->user();
        abort_unless($resident instanceof User && $resident->isResident(), 403);

        if ($resident->hasVerifiedEmail()) {
            return redirect()->route('resident.account');
        }

        $verificationCode = $resident->emailVerificationCode;
        if (! $verificationCode || $verificationCode->expires_at->isPast()) {
            $sent = $this->verificationService->sendCode($resident);

            return redirect()->route('verification.notice')
                ->with('status', $sent ? 'verification-code-sent' : 'verification-code-wait');
        }

        return view('auth.verify-email');
    }
}
