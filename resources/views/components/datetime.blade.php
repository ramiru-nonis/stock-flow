@props(['value'])

@php($local = $value->timezone(config('shop.timezone')))

<time datetime="{{ $value->toIso8601String() }}" {{ $attributes->merge(['class' => 'whitespace-nowrap']) }}>{{ $local->format('d M Y, h:i A') }}</time>
