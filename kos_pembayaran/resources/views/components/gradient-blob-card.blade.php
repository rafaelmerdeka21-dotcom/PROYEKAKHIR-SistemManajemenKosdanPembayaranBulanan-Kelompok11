@props(['innerClass' => 'p-4'])

<div {{ $attributes->merge(['class' => 'gradient-blob-card']) }}>
    <div class="gradient-blob-card__blob" aria-hidden="true"></div>
    <div class="gradient-blob-card__inner {{ $innerClass }}">
        {{ $slot }}
    </div>
</div>
