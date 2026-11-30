@props(['action', 'confirm', 'label' => 'Delete'])

{{-- A real HTML form: CSRF-protected, and the route enforces the delete policy.
     Js::from() safely encodes the message, including quotes in names. --}}
<form method="POST" action="{{ $action }}" class="inline" onsubmit="return confirm({{ Illuminate\Support\Js::from($confirm) }})">
    @csrf
    @method('DELETE')
    <button type="submit" {{ $attributes->merge(['class' => 'link-danger']) }}>{{ $label }}</button>
</form>
