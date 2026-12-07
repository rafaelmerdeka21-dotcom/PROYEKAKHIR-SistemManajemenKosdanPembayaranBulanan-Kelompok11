<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
        <meta name="color-scheme" content="light dark">
        @include('components.theme-init')
        <meta name="csrf-token" content="{{ csrf_token() }}">

        <title>{{ $title ?? 'KosKu' }}</title>

        <link rel="preconnect" href="https://fonts.googleapis.com">
        <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
        <link href="https://fonts.googleapis.com/css2?family=Material+Symbols+Outlined:wght,FILL@100..700,0..1&display=swap" rel="stylesheet">
        @vite(['resources/css/app.css', 'resources/js/app.js'])
    </head>
    <body class="relative min-h-screen bg-slate-50 font-sans text-slate-800 antialiased">
        <canvas data-kinetic-grid class="pointer-events-none fixed inset-0 z-0 h-full w-full" aria-hidden="true"></canvas>

        <div
            data-app-loader
            class="app-loader"
            role="status"
            aria-live="polite"
            aria-label="Memuat aplikasi KosKu"
            hidden
        >
            <div class="app-loader__content">
                <x-application-logo class="h-auto w-44" />
                <progress class="loading-spinner" aria-label="Memuat aplikasi KosKu"></progress>
                <p class="text-sm font-medium text-slate-600">Menyiapkan dashboard...</p>
            </div>
        </div>

        <div data-dashboard-shell class="dashboard-shell relative z-10 min-h-screen">
            <a class="skip-link" href="#app-main">Lewati ke konten utama</a>
            @include('layouts.navigation')

            <main id="app-main" tabindex="-1" class="dashboard-canvas min-h-screen min-w-0 px-4 pb-28 pt-24 sm:px-6 lg:px-8 lg:pb-10 lg:pt-8">
                <div class="mx-auto w-full max-w-7xl">
                    @isset($selectedProperty)
                        <p class="mb-4 truncate text-sm font-medium text-slate-500">{{ $selectedProperty?->name ?? 'Semua properti' }}</p>
                    @endisset

                    @isset($header)
                        <header class="mb-6 border-b border-slate-200 pb-4">
                            {{ $header }}
                        </header>
                    @endisset

                    @isset($slot)
                        {{ $slot }}
                    @else
                        @yield('content')
                    @endisset
                </div>
            </main>
        </div>
        @include('components.flash-toast')
        @stack('scripts')
    </body>
</html>
