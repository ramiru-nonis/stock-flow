@props(['title', 'message' => null])

<div class="px-6 py-12 text-center">
    <p class="text-sm font-semibold text-slate-800">{{ $title }}</p>

    @if ($message)
        <p class="mt-1 text-sm text-slate-500">{{ $message }}</p>
    @endif

    @if ($slot->isNotEmpty())
        <div class="mt-4">{{ $slot }}</div>
    @endif
</div>
