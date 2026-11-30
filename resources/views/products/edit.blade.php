<x-app-layout title="Edit product">
    <x-slot name="header">
        <x-page-header title="Edit product" :subtitle="$product->name" />
    </x-slot>

    <form method="POST" action="{{ route('products.update', $product) }}" class="card max-w-3xl p-6">
        @csrf
        @method('PUT')

        <div class="mb-5 flex flex-wrap items-center justify-between gap-3 rounded-lg bg-slate-50 px-4 py-3 text-sm text-slate-700">
            <span>Current stock: <strong>{{ number_format($product->quantity) }}</strong> (read only)</span>
            <span class="flex gap-4">
                <a href="{{ route('stock.in', ['product' => $product->id]) }}" class="link-action">Stock In</a>
                <a href="{{ route('stock.out', ['product' => $product->id]) }}" class="link-action">Stock Out</a>
            </span>
        </div>

        @include('products._form')

        <div class="mt-6 flex justify-end gap-3">
            <a href="{{ route('products.show', $product) }}" class="btn-secondary">Cancel</a>
            <button type="submit" class="btn-primary">Update product</button>
        </div>
    </form>
</x-app-layout>
