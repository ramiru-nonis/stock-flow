<x-app-layout :title="$type->label()">
    <x-slot name="header">
        <x-page-header :title="$type->label()"
                       :subtitle="$type === App\Enums\MovementType::In ? 'Record items arriving in the shop.' : 'Record items leaving the shop: sales, damage or adjustments.'" />
    </x-slot>

    <livewire:stock-movement-form :type="$type" :product-id="$productId" />
</x-app-layout>
