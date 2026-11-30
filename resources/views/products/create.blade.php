<x-app-layout title="Add product">
    <x-slot name="header">
        <x-page-header title="Add product" />
    </x-slot>

    <form method="POST" action="{{ route('products.store') }}" class="card max-w-3xl p-6">
        @csrf

        <p class="mb-5 rounded-lg bg-sky-50 px-4 py-3 text-sm text-sky-800">
            New products start with <strong>0 stock</strong>. After saving, use <strong>Stock In</strong> so that every unit appears in the audit history.
        </p>

        @include('products._form')

        <div class="mt-6 flex justify-end gap-3">
            <a href="{{ route('products.index') }}" class="btn-secondary">Cancel</a>
            <button type="submit" class="btn-primary">Save product</button>
        </div>
    </form>
</x-app-layout>
