<x-app-layout :title="$product->name">
    <x-slot name="header">
        <x-page-header :title="$product->name" :subtitle="'SKU '.$product->sku">
            <x-slot name="actions">
                <a href="{{ route('stock.in', ['product' => $product->id]) }}" class="btn-stock-in"><span aria-hidden="true">↓</span> Stock In</a>
                <a href="{{ route('stock.out', ['product' => $product->id]) }}" class="btn-stock-out"><span aria-hidden="true">↑</span> Stock Out</a>

                @can('update', $product)
                    <a href="{{ route('products.edit', $product) }}" class="btn-secondary">Edit</a>
                @endcan

                @can('delete', $product)
                    <x-delete-button :action="route('products.destroy', $product)"
                                     :confirm="'Delete '.$product->name.'? Its stock history will be kept.'"
                                     class="btn-secondary !text-red-700" />
                @endcan
            </x-slot>
        </x-page-header>
    </x-slot>

    <div class="card">
        <dl class="grid gap-5 p-6 sm:grid-cols-2 lg:grid-cols-4">
            <div>
                <dt class="text-sm text-slate-500">Category</dt>
                <dd class="mt-1 font-semibold text-slate-900">{{ $product->category->name }}</dd>
            </div>
            <div>
                <dt class="text-sm text-slate-500">Selling price</dt>
                <dd class="mt-1"><x-price :amount="$product->selling_price" :rate="$usdRate" /></dd>
            </div>
            <div>
                <dt class="text-sm text-slate-500">Current stock</dt>
                <dd class="mt-1"><x-stock-level :product="$product" /></dd>
            </div>
            <div>
                <dt class="text-sm text-slate-500">Low-stock threshold</dt>
                <dd class="mt-1 font-semibold text-slate-900">{{ number_format($product->low_stock_threshold) }}</dd>
            </div>
            <div class="sm:col-span-2 lg:col-span-4">
                <dt class="text-sm text-slate-500">Description</dt>
                <dd class="mt-1 whitespace-pre-line text-slate-700">{{ $product->description ?: 'No description.' }}</dd>
            </div>
        </dl>
    </div>

    @if ($movements !== null)
        <section class="card mt-6" aria-labelledby="history-heading">
            <div class="card-header">
                <h2 id="history-heading" class="card-title">Latest movements for this product</h2>
                <a href="{{ route('stock-history.index', ['product' => $product->id]) }}" class="link-action">Full history →</a>
            </div>

            @if ($movements->isEmpty())
                <x-empty-state title="No movements recorded yet" />
            @else
                <div class="table-wrap">
                    <table class="table">
                        <thead>
                            <tr>
                                <th scope="col">Date / time</th>
                                <th scope="col">Type</th>
                                <th scope="col">Qty</th>
                                <th scope="col">Reason</th>
                                <th scope="col">Note</th>
                                <th scope="col">User</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($movements as $movement)
                                <tr>
                                    <td><x-datetime :value="$movement->created_at" /></td>
                                    <td><x-movement-badge :type="$movement->type" /></td>
                                    <td class="font-semibold">{{ number_format($movement->quantity) }}</td>
                                    <td>{{ $movement->reason->label() }}</td>
                                    <td>{{ $movement->note ?? '—' }}</td>
                                    <td>{{ $movement->user->name }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </section>
    @endif
</x-app-layout>
