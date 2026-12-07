@props(['title' => 'KosKu'])

<!DOCTYPE html>
<html lang="id">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="color-scheme" content="light">
        @include('components.theme-init')
        <meta name="csrf-token" content="{{ csrf_token() }}">

        <title>{{ $title ?? 'KosKu' }}</title>

        <link rel="preload" as="image" href="{{ asset('images/kos-bg.jpg') }}">
        <link rel="preconnect" href="https://fonts.googleapis.com">
        <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
        <link href="https://fonts.googleapis.com/css2?family=Material+Symbols+Outlined:wght,FILL@100..700,0..1&display=swap" rel="stylesheet">
        <link href="https://fonts.googleapis.com/css2?family=Playfair+Display:wght@400;600;700&family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
        @vite(['resources/css/app.css', 'resources/js/app.js'])
    </head>
    <body class="auth-bg-page min-h-screen overflow-x-hidden overflow-y-auto">

        {{-- Full-bleed background --}}
        <div class="auth-bg-overlay" aria-hidden="true"></div>

        {{-- Main layout --}}
        <main class="auth-main">

            {{-- Bottom-left floating info card --}}
            <div class="auth-left-wrapper" aria-hidden="true">
                <div class="auth-left-card">
                    @if (request()->routeIs('register'))
                        <h2 class="auth-left-card__heading">Mulai Kelola atau Sewa Kos Lebih Praktis</h2>
                        <p class="auth-left-card__sub">Daftar sekarang untuk menikmati kemudahan manajemen hunian.</p>
                    @elseif (request()->routeIs('password.request'))
                        <h2 class="auth-left-card__heading">Akses Akun Anda Kembali dengan Aman</h2>
                        <p class="auth-left-card__sub">Pulihkan kata sandi Anda hanya dalam beberapa langkah.</p>
                    @else
                        <h2 class="auth-left-card__heading">Hunian Nyaman, Pengelolaan Mudah</h2>
                        <p class="auth-left-card__sub">Temukan dan kelola kamar kos Anda dengan praktis dalam satu sistem.</p>
                    @endif
                </div>
                <div class="auth-left-card__dots">
                    <span class="auth-dot {{ !request()->routeIs('register') && !request()->routeIs('password.request') ? 'auth-dot--active' : '' }}"></span>
                    <span class="auth-dot {{ request()->routeIs('register') ? 'auth-dot--active' : '' }}"></span>
                    <span class="auth-dot {{ request()->routeIs('password.request') ? 'auth-dot--active' : '' }}"></span>
                </div>
            </div>

            {{-- Right glass panel --}}
            <div class="auth-glass-panel">
                {{-- Brand pill badge --}}
                <div class="auth-brand-pill">
                    <span class="material-symbols-outlined text-sm" aria-hidden="true" style="font-variation-settings:'FILL' 1">home</span>
                    <span>KosKu</span>
                </div>

                {{-- Slot: form content from each auth page --}}
                {{ $slot }}
            </div>
        </main>

        @include('components.flash-toast')
    </body>
</html>
