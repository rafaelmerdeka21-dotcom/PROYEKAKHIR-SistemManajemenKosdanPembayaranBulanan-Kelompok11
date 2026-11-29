<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class EnsureUserAccountIsActive
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if (! $user) {
            return $next($request);
        }

        if (! $user->isOwner() && ! $user->isStaff() && ! $user->isResident()) {
            Auth::guard('web')->logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            return redirect()->route('login')->withErrors([
                'email' => 'Jenis akun ini tidak memiliki akses ke aplikasi.',
            ]);
        }

        $sessionVersion = $request->session()->get('auth_version');
        if ($user->status !== 'active' || ($sessionVersion !== null && (int) $sessionVersion !== (int) $user->auth_version)) {
            Auth::guard('web')->logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            return redirect()->route('login')->withErrors([
                'email' => $user->status !== 'active'
                    ? 'Akun ini dinonaktifkan. Hubungi pemilik.'
                    : 'Sesi berakhir. Masuk lagi untuk melanjutkan.',
            ]);
        }

        if ($sessionVersion === null) {
            $request->session()->put('auth_version', (int) $user->auth_version);
        }

        if ($user->isStaff() && $user->assignedProperties()->doesntExist()) {
            Auth::guard('web')->logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            return redirect()->route('login')->withErrors([
                'email' => 'Akses ke properti sudah dicabut. Hubungi pemilik untuk mendapatkan akses kembali.',
            ]);
        }

        return $next($request);
    }
}
