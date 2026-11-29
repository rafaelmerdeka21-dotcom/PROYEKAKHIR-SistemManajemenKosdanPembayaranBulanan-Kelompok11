<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Services\ResidentEmailVerificationService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class EmailVerificationNotificationController extends Controller
{
    public function __construct(private ResidentEmailVerificationService $verificationService)
    {
    }

    public function store(Request $request): RedirectResponse
    {
        $resident = $request->user();
        abort_unless($resident instanceof User && $resident->isResident(), 403);

        if ($resident->hasVerifiedEmail()) {
            return redirect()->route('resident.account');
        }

        if (! $this->verificationService->sendCode($resident)) {
            return back()->with('status', 'verification-code-wait');
        }

        return back()->with('status', 'verification-code-sent');
    }
}
