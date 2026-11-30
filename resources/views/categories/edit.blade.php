<x-app-layout title="Edit category">
    <x-slot name="header">
        <x-page-header title="Edit category" :subtitle="$category->name" />
    </x-slot>

    <form method="POST" action="{{ route('categories.update', $category) }}" class="card max-w-2xl p-6">
        @csrf
        @method('PUT')
        @include('categories._form')

        <div class="mt-6 flex justify-end gap-3">
            <a href="{{ route('categories.index') }}" class="btn-secondary">Cancel</a>
            <button type="submit" class="btn-primary">Update category</button>
        </div>
    </form>
</x-app-layout>
