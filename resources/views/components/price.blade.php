@props(['amount', 'rate' => null])

{{-- Base price from the database, plus an approximation calculated at render time. --}}
<div {{ $attributes->merge(['class' => 'whitespace-nowrap']) }}>
    <span class="font-semibold text-slate-900">{{ config('shop.currency.base') }} {{ number_format((float) $amount, 2) }}</span>

    @if ($rate !== null)
        <span class="block text-xs text-slate-500">
            ≈ {{ config('shop.currency.display') }} ${{ number_format((float) $amount * $rate, 2) }}
        </span>
    @endif
</div>
