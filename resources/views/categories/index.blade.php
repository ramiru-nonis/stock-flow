<x-app-layout title="Categories">
    <x-slot name="header">
        <x-page-header title="Categories" subtitle="How the shop's products are organised.">
            @can('create', App\Models\Category::class)
                <x-slot name="actions">
                    <a href="{{ route('categories.create') }}" class="btn-primary">+ Add category</a>
                </x-slot>
            @endcan
        </x-page-header>
    </x-slot>

    <div class="card">
        @if ($categories->isEmpty())
            <x-empty-state title="No categories yet" />
        @else
            <div class="table-wrap">
                <table class="table">
                    <thead>
                        <tr>
                            <th scope="col">Name</th>
                            <th scope="col">Description</th>
                            <th scope="col">Products</th>
                            <th scope="col"><span class="sr-only">Actions</span></th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($categories as $category)
                            <tr>
                                <td class="font-semibold">{{ $category->name }}</td>
                                <td>{{ $category->description ?? '—' }}</td>
                                <td>
                                    <a href="{{ route('products.index', ['category' => $category->id]) }}" class="link-action">{{ $category->products_count }}</a>
                                </td>
                                <td>
                                    <div class="flex justify-end gap-3">
                                        @can('update', $category)
                                            <a href="{{ route('categories.edit', $category) }}" class="link-action">Edit</a>
                                        @endcan

                                        @can('delete', $category)
                                            <x-delete-button :action="route('categories.destroy', $category)"
                                                             :confirm="'Delete the category '.$category->name.'?'" />
                                        @endcan
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            <div class="border-t border-slate-200 px-4 py-3">{{ $categories->links() }}</div>
        @endif
    </div>
</x-app-layout>
