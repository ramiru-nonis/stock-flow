@props(['type'])

{{-- Direction is shown with an arrow and text, never by colour alone. --}}
@if ($type === App\Enums\MovementType::In)
    <span class="badge bg-emerald-50 text-emerald-800 ring-emerald-600/30">
        <span aria-hidden="true">↓</span> {{ $type->label() }}
    </span>
@else
    <span class="badge bg-amber-50 text-amber-800 ring-amber-600/30">
        <span aria-hidden="true">↑</span> {{ $type->label() }}
    </span>
@endif
