<x-app-layout title="Profil Pemilik - KosKu">
    <x-slot name="header">
        <h1 class="text-2xl font-bold tracking-tight text-navy-900 sm:text-3xl">
            Profil pemilik
        </h1>
    </x-slot>

    <div class="mx-auto max-w-4xl space-y-5">
        <div data-reveal-card class="rounded-xl border border-slate-200 bg-white p-5 sm:p-7">
            @include('profile.partials.update-profile-information-form')
        </div>

        <div data-reveal-card class="rounded-xl border border-slate-200 bg-white p-5 sm:p-7">
            @include('profile.partials.update-password-form')
        </div>

        <div data-reveal-card class="rounded-xl border border-red-200 bg-white p-5 sm:p-7">
            @include('profile.partials.delete-user-form')
        </div>
    </div>
</x-app-layout>
