<div class="card">
    <div class="grid gap-3 border-b border-slate-200 p-4 sm:grid-cols-[1fr_14rem_auto_auto] sm:items-end">
        <div>
            <label for="low-search" class="form-label">Search</label>
            <input id="low-search" type="search" class="form-control" placeholder="Product name or SKU"
                   wire:model.live.debounce.300ms="search">
        </div>

        <div>
            <label for="low-category" class="form-label">Category</label>
            <select id="low-category" class="form-control" wire:model.live="categoryId">
                <option value="">All categories</option>
                @foreach ($categories as $id => $name)
                    <option value="{{ $id }}">{{ $name }}</option>
                @endforeach
            </select>
        </div>

        <label class="flex items-center gap-2 pb-2 text-sm text-slate-700">
            <input type="checkbox" class="rounded border-slate-300 text-indigo-600 focus:ring-indigo-500" wire:model.live="outOfStockOnly">
            Out of stock only
        </label>

        <button type="button" class="btn-secondary" wire:click="clearFilters">Clear</button>
    </div>

    <p wire:loading.delay role="status" class="px-4 py-2 text-sm text-indigo-700">Loading…</p>

    @if ($products->isEmpty())
        <x-empty-state title="Nothing to restock" message="No products match: everything is above its threshold." />
    @else
        <div class="table-wrap" wire:loading.class="opacity-50">
            <table class="table">
                <thead>
                    <tr>
                        <th scope="col">Product</th>
                        <th scope="col">SKU</th>
                        <th scope="col">Category</th>
                        <th scope="col">Current quantity</th>
                        <th scope="col">Threshold</th>
                        <th scope="col"><span class="sr-only">Actions</span></th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($products as $product)
                        <tr wire:key="low-{{ $product->id }}">
                            <td><a href="{{ route('products.show', $product) }}" class="font-semibold text-slate-900 hover:text-indigo-700">{{ $product->name }}</a></td>
                            <td>{{ $product->sku }}</td>
                            <td>{{ $product->category->name }}</td>
                            <td><x-stock-level :product="$product" /></td>
                            <td>{{ number_format($product->low_stock_threshold) }}</td>
                            <td class="text-right">
                                @can('create', App\Models\StockMovement::class)
                                    <a href="{{ route('stock.in', ['product' => $product->id]) }}" class="btn-stock-in btn-sm">Restock</a>
                                @endcan
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>

        <div class="border-t border-slate-200 px-4 py-3">{{ $products->links() }}</div>
    @endif
</div>
