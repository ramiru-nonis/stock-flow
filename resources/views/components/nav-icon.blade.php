@props(['name'])

@php
    $path = match ($name) {
        'home' => 'M3 12l9-9 9 9M5 10v10h5v-6h4v6h5V10',
        'box' => 'M21 8l-9-5-9 5 9 5 9-5zM3 8v8l9 5 9-5V8M12 13v8',
        'tag' => 'M3 3h8l10 10-8 8L3 11V3zM7.5 7.5h.01',
        'in' => 'M12 3v12m0 0l-5-5m5 5l5-5M4 21h16',
        'out' => 'M12 15V3m0 0L7 8m5-5l5 5M4 21h16',
        'alert' => 'M12 9v4m0 4h.01M10.3 4L2.5 18a2 2 0 001.7 3h15.6a2 2 0 001.7-3L13.7 4a2 2 0 00-3.4 0z',
        'clock' => 'M12 7v5l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z',
        'users' => 'M16 21v-2a4 4 0 00-4-4H6a4 4 0 00-4 4v2M9 11a4 4 0 100-8 4 4 0 000 8zm13 10v-2a4 4 0 00-3-3.87M16 3.13a4 4 0 010 7.75',
        default => 'M12 12h.01',
    };
@endphp

<svg {{ $attributes }} fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor" aria-hidden="true">
    <path stroke-linecap="round" stroke-linejoin="round" d="{{ $path }}" />
</svg>
