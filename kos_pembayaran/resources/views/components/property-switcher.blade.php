@props([
    'properties',
    'selectedProperty' => null,
    'route',
    'hiddenParams' => [],
])

@php
    $selectId = 'property-switcher-' . str_replace('.', '-', $route);
@endphp

<div class="flex flex-wrap items-center justify-between gap-3 rounded-xl border border-slate-200 bg-white px-4 py-3 shadow-sm">
    <div class="flex items-center gap-2.5">
        <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-lg bg-blue-50 text-blue-700">
            <span class="material-symbols-outlined text-lg" aria-hidden="true">apartment</span>
        </span>
        <div>
            <span class="block text-[11px] font-semibold uppercase tracking-wider text-slate-500">Kos yang dikelola</span>
            <span class="block text-sm font-bold text-navy-900">{{ $selectedProperty?->name ?? 'Belum ada properti aktif' }}</span>
        </div>
    </div>

    @if ($properties->count() > 1)
        <form method="GET" action="{{ route($route) }}" class="flex items-center gap-2">
            @foreach ($hiddenParams as $paramName => $paramValue)
                @if ($paramValue !== null && $paramValue !== '')
                    <input type="hidden" name="{{ $paramName }}" value="{{ $paramValue }}">
                @endif
            @endforeach
            <label for="{{ $selectId }}" class="sr-only">Pilih properti kos</label>
            <select
                id="{{ $selectId }}"
                name="property_id"
                onchange="this.form.submit()"
                class="h-10 rounded-lg border border-slate-300 bg-slate-50 px-3 text-sm font-medium text-slate-800 focus:border-blue-600 focus:bg-white focus:outline-none focus:ring-2 focus:ring-blue-600/20"
            >
                @foreach ($properties as $property)
                    <option value="{{ $property->id }}" @selected($property->id === $selectedProperty?->id)>
                        {{ $property->name }}
                    </option>
                @endforeach
            </select>
            <button
                type="submit"
                class="h-10 rounded-lg bg-navy-900 px-3.5 text-xs font-semibold text-white transition hover:bg-navy-800"
            >
                Pilih
            </button>
        </form>
    @endif
</div>
