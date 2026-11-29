@props(['inverse' => false])

<div {{ $attributes->class(['brand-lockup', 'brand-lockup--inverse' => $inverse]) }}>
    <x-application-logo class="brand-lockup__image" />
</div>
