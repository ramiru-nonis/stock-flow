<x-app-layout title="Products">
    <x-slot name="header">
        <x-page-header title="Products" subtitle="Search the catalogue and check stock levels.">
            @can('create', App\Models\Product::class)
                <x-slot name="actions">
                    <a href="{{ route('products.create') }}" class="btn-primary">+ Add product</a>
                </x-slot>
            @endcan
        </x-page-header>
    </x-slot>

    <livewire:product-table />
</x-app-layout>
