@extends('layouts.app', [
    'title' => 'Template Pesan WhatsApp - KosKu',
    'backUrl' => route('settings.index')
])

@section('content')
<div class="space-y-6 max-w-3xl mx-auto pb-12">

    <div>
        <span class="text-xs font-semibold text-slate-500 uppercase tracking-wider">Komunikasi Otomatis</span>
        <h1 class="text-2xl font-bold text-navy-900 tracking-tight">Template Pesan WhatsApp</h1>
        <p class="text-xs text-slate-500 mt-0.5">Sesuaikan isi format pesan yang akan dikirimkan kepada penghuni — <span class="font-semibold text-navy-900">{{ $selectedProperty?->name ?? 'Belum ada properti' }}</span></p>
    </div>

    <!-- Active Property Context & Switcher -->
    <x-property-switcher :properties="$properties" :selected-property="$selectedProperty" route="settings.templates" />

    <form method="POST" action="{{ route('settings.templates.update') }}" class="space-y-6">
        @csrf
        <input type="hidden" name="property_id" value="{{ $selectedProperty?->id }}">

        @php
            $templateConfigs = [
                'new_invoice' => [
                    'label' => '1. Template Tagihan Baru',
                    'desc' => 'Dikirimkan saat tagihan pertama kali terbit sebelum jatuh tempo.'
                ],
                'due_reminder' => [
                    'label' => '2. Template Pengingat Jatuh Tempo',
                    'desc' => 'Pengingat sopan menjelang atau pada hari H jatuh tempo.'
                ],
                'overdue_reminder' => [
                    'label' => '3. Template Pengingat Terlambat',
                    'desc' => 'Pengingat setelah melewati batas jatuh tempo dan masa tenggang.'
                ],
                'payment_confirmation' => [
                    'label' => '4. Template Konfirmasi Pembayaran',
                    'desc' => 'Bukti konfirmasi terima uang setelah pembayaran diverifikasi.'
                ],
            ];
        @endphp

        @foreach($templateConfigs as $key => $cfg)
            <div class="bg-white rounded-xl border border-slate-200 p-5 shadow-sm space-y-2">
                <div class="flex items-center justify-between">
                    <label for="template_{{ $key }}" class="block text-sm font-bold text-navy-900">
                        {{ $cfg['label'] }}
                    </label>
                </div>
                <p class="text-xs text-slate-500">{{ $cfg['desc'] }}</p>

                <textarea
                    name="templates[{{ $key }}]"
                    id="template_{{ $key }}"
                    rows="6"
                    class="w-full p-3.5 bg-white border border-slate-500 rounded-lg text-sm text-slate-800 focus:outline-none focus:border-blue-600 focus:ring-2 focus:ring-blue-600/20 font-mono leading-relaxed"
                >{{ old("templates.{$key}", $templates[$key] ?? '') }}</textarea>
            </div>
        @endforeach

        <div class="flex justify-end pt-2">
            <button
                type="submit"
                class="h-12 px-8 bg-blue-600 hover:bg-blue-700 active:bg-blue-800 text-white font-bold text-sm rounded-lg shadow-sm transition flex items-center gap-2"
            >
                <span class="material-symbols-outlined text-lg">save</span>
                <span>Simpan Seluruh Template</span>
            </button>
        </div>
    </form>
</div>

@endsection
