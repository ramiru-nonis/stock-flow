@props(['label', 'value', 'href' => null, 'icon', 'tone' => 'indigo', 'hint' => null])

@php
    $toneClasses = match ($tone) {
        'amber' => 'bg-amber-100 text-amber-700',
        'emerald' => 'bg-emerald-100 text-emerald-700',
        'sky' => 'bg-sky-100 text-sky-700',
        default => 'bg-indigo-100 text-indigo-700',
    };
    $tag = $href ? 'a' : 'div';
@endphp

<{{ $tag }} @if ($href) href="{{ $href }}" @endif
    {{ $attributes->class(['card flex items-center gap-4 p-5', 'transition hover:border-indigo-300 hover:shadow focus:outline-none focus:ring-2 focus:ring-indigo-500' => $href]) }}>
    <span class="flex size-12 shrink-0 items-center justify-center rounded-lg {{ $toneClasses }}">
        <x-nav-icon :name="$icon" class="size-6" />
    </span>

    <span>
        <span class="block text-sm font-medium text-slate-500">{{ $label }}</span>
        <span class="block text-2xl font-bold text-slate-900">{{ number_format($value) }}</span>
        @if ($hint)
            <span class="block text-xs text-slate-500">{{ $hint }}</span>
        @endif
    </span>
</{{ $tag }}>
