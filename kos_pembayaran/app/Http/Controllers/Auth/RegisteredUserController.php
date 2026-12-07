<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Illuminate\View\View;

class RegisteredUserController extends Controller
{
    public function create(): View
    {
        return view('auth.register');
    }

    public function store(Request $request): RedirectResponse
    {
        $email = $request->input('email');
        if (is_string($email)) {
            $request->merge(['email' => Str::lower(trim($email))]);
        }

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'lowercase', 'email', 'regex:/^[^@\s]+@[^@\s]+\.[a-zA-Z]{2,}$/', 'max:255', 'unique:users,email'],
            'whatsapp_number' => ['nullable', 'string', 'max:30'],
            'password' => ['required', 'string', 'min:8', 'confirmed'],
        ], [
            'name.required' => 'Nama lengkap wajib diisi.',
            'email.required' => 'Email wajib diisi.',
            'email.email' => 'Masukkan alamat email yang valid.',
            'email.regex' => 'Email harus menyertakan domain yang valid (contoh: nama@gmail.com atau nama@domain.id).',
            'email.unique' => 'Email ini sudah terdaftar. Silakan masuk atau gunakan email lain.',
            'password.required' => 'Kata sandi wajib diisi.',
            'password.min' => 'Kata sandi harus memiliki minimal :min karakter.',
            'password.confirmed' => 'Konfirmasi kata sandi tidak cocok.',
        ]);

        $attributes = [
            'name' => $validated['name'],
            'email' => $validated['email'],
            'password' => Hash::make($validated['password']),
            'role' => 'resident',
            'status' => 'active',
        ];

        if (Schema::hasColumn('users', 'whatsapp_number') && ! empty($validated['whatsapp_number'])) {
            $digits = preg_replace('/\D+/', '', $validated['whatsapp_number']) ?? '';
            if (str_starts_with($digits, '0')) {
                $digits = '62'.substr($digits, 1);
            } elseif ($digits !== '' && ! str_starts_with($digits, '62')) {
                $digits = '62'.$digits;
            }
            $attributes['whatsapp_number'] = $digits !== '' ? '+'.$digits : null;
        }

        $resident = User::create($attributes);

        Auth::login($resident);
        $request->session()->regenerate();
        $request->session()->put('auth_version', (int) $resident->auth_version);

        return redirect()->route('resident.account')
            ->with('toast_success', 'Akun Penghuni berhasil dibuat.');
    }
}
