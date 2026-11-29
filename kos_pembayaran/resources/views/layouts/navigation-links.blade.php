@foreach ($navigationGroups as $groupName => $items)
    <section class="space-y-1">
        <h2 data-navigation-label class="px-3 pb-1 text-xs font-semibold uppercase tracking-[0.12em] text-slate-500">{{ $groupName }}</h2>
        @foreach ($items as $item)
            @php($isActive = request()->routeIs(...$item['active']))
            <a
                href="{{ route($item['route']) }}"
                @if ($isActive) aria-current="page" @endif
                data-navigation-item
                aria-label="{{ $item['label'] }}"
                title="{{ $item['label'] }}"
                class="{{ $isActive ? 'bg-blue-50 text-blue-800' : 'text-slate-700 hover:bg-slate-50 hover:text-slate-950' }} flex min-h-11 items-center gap-3 rounded-xl px-3 text-sm font-semibold transition"
            >
                <x-ui-icon :name="$item['icon']" class="h-5 w-5 shrink-0" />
                <span data-navigation-link-label>{{ $item['label'] }}</span>
                @if ($item['route'] === 'perlu_ditagih.index' && isset($unhandledRemindersCount) && $unhandledRemindersCount > 0)
                    <span data-navigation-badge class="ml-auto rounded-full bg-red-100 px-2 py-0.5 text-xs font-bold text-red-700">{{ $unhandledRemindersCount }}</span>
                @endif
            </a>
        @endforeach
    </section>
@endforeach
