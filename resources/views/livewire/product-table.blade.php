<div class="card">
    <div class="grid gap-3 border-b border-slate-200 p-4 sm:grid-cols-[1fr_14rem_auto] sm:items-end">
        <div>
            <label for="product-search" class="form-label">Search</label>
            <input id="product-search" type="search" class="form-control" placeholder="Product name or SKU"
                   wire:model.live.debounce.300ms="search">
        </div>

        <div>
            <label for="product-category" class="form-label">Category</label>
            <select id="product-category" class="form-control" wire:model.live="categoryId">
                <option value="">All categories</option>
                @foreach ($categories as $id => $name)
                    <option value="{{ $id }}">{{ $name }}</option>
                @endforeach
            </select>
        </div>

        <button type="button" class="btn-secondary" wire:click="clearFilters">Clear</button>
    </div>

    <p wire:loading.delay role="status" class="px-4 py-2 text-sm text-indigo-700">Loading products…</p>

    @if ($products->isEmpty())
        <x-empty-state title="No products found"
                       :message="$search !== '' || $categoryId !== '' ? 'Try a different search or clear the filters.' : 'No products have been added yet.'" />
    @else
        <div class="table-wrap" wire:loading.class="opacity-50">
            <table class="table">
                <thead>
                    <tr>
                        <th scope="col">Product</th>
                        <th scope="col">Category</th>
                        <th scope="col">Selling price</th>
                        <th scope="col">Stock</th>
                        <th scope="col"><span class="sr-only">Actions</span></th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($products as $product)
                        <tr wire:key="product-{{ $product->id }}">
                            <td>
                                <a href="{{ route('products.show', $product) }}" class="font-semibold text-slate-900 hover:text-indigo-700">{{ $product->name }}</a>
                                <span class="block text-xs text-slate-500">{{ $product->sku }}</span>
                            </td>
                            <td>{{ $product->category->name }}</td>
                            <td><x-price :amount="$product->selling_price" :rate="$usdRate" /></td>
                            <td><x-stock-level :product="$product" /></td>
                            <td>
                                <div class="flex flex-wrap items-center justify-end gap-3">
                                    @can('create', App\Models\StockMovement::class)
                                        <a href="{{ route('stock.in', ['product' => $product->id]) }}" class="link-action !text-emerald-700">In</a>
                                        <a href="{{ route('stock.out', ['product' => $product->id]) }}" class="link-action !text-amber-700">Out</a>
                                    @endcan

                                    <a href="{{ route('products.show', $product) }}" class="link-action">View</a>

                                    @can('update', $product)
                                        <a href="{{ route('products.edit', $product) }}" class="link-action">Edit</a>
                                    @endcan

                                    @can('delete', $product)
                                        <x-delete-button :action="route('products.destroy', $product)"
                                                         :confirm="'Delete '.$product->name.'? Its stock history will be kept.'" />
                                    @endcan
                                </div>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    @endif

    <div class="border-t border-slate-200 px-4 py-3">
        {{ $products->links() }}

        <p class="mt-2 text-xs text-slate-500">
            @if ($usdRate !== null)
                {{ config('shop.currency.display') }} amounts are approximate conversions. Exchange rates by
                <a href="https://www.exchangerate-api.com" class="underline" rel="noopener noreferrer" target="_blank">ExchangeRate-API</a>.
            @else
                {{ config('shop.currency.display') }} conversion is currently unavailable. Prices are shown in {{ config('shop.currency.base') }}.
            @endif
        </p>
    </div>
</div>
