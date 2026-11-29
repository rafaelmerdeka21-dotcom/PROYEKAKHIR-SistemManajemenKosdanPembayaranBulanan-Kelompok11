@props(['disabled' => false])

<input @disabled($disabled) {{ $attributes->merge(['class' => 'rounded-lg border-slate-300 bg-slate-50 text-base text-slate-800 shadow-none focus:border-blue-600 focus:ring-blue-600']) }}>
