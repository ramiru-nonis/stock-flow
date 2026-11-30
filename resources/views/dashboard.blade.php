<x-app-layout title="Dashboard">
    <x-slot name="header">
        <x-page-header title="Dashboard" :subtitle="'Welcome back, '.auth()->user()->name.'.'">
            <x-slot name="actions">
                <a href="{{ route('stock.in') }}" class="btn-stock-in"><span aria-hidden="true">↓</span> Stock In</a>
                <a href="{{ route('stock.out') }}" class="btn-stock-out"><span aria-hidden="true">↑</span> Stock Out</a>
            </x-slot>
        </x-page-header>
    </x-slot>

    <div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
        <x-stat-card label="Total Products" :value="$stats['total_products']" icon="box" :href="route('products.index')" />
        <x-stat-card label="Low Stock Products" :value="$stats['low_stock']" icon="alert" tone="amber" :href="route('low-stock.index')" />
        <x-stat-card label="Total Categories" :value="$stats['categories']" icon="tag" tone="sky" :href="route('categories.index')" />
        <x-stat-card label="Recent Stock Movements" :value="$stats['movements_last_7_days']" icon="clock" tone="emerald" hint="in the last 7 days" />
    </div>

    <div class="mt-6 grid gap-6 xl:grid-cols-3">
        <section class="card xl:col-span-2" aria-labelledby="recent-heading">
            <div class="card-header">
                <h2 id="recent-heading" class="card-title">Recent stock movements</h2>
                @can('viewAny', App\Models\StockMovement::class)
                    <a href="{{ route('stock-history.index') }}" class="link-action">Full history →</a>
                @endcan
            </div>

            @if ($recentMovements->isEmpty())
                <x-empty-state title="No stock movements yet" message="Record a Stock In to get started." />
            @else
                <div class="table-wrap">
                    <table class="table">
                        <thead>
                            <tr>
                                <th scope="col">Product</th>
                                <th scope="col">Type</th>
                                <th scope="col">Qty</th>
                                <th scope="col">Reason</th>
                                <th scope="col">User</th>
                                <th scope="col">Date / time</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($recentMovements as $movement)
                                <tr>
                                    <td class="font-medium">
                                        {{ $movement->product->name }}
                                        @if ($movement->product->trashed())
                                            <span class="text-xs text-slate-400">(deleted)</span>
                                        @endif
                                    </td>
                                    <td><x-movement-badge :type="$movement->type" /></td>
                                    <td class="font-semibold">{{ number_format($movement->quantity) }}</td>
                                    <td>{{ $movement->reason->label() }}</td>
                                    <td>{{ $movement->user->name }}</td>
                                    <td><x-datetime :value="$movement->created_at" /></td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </section>

        <section class="card" aria-labelledby="alerts-heading">
            <div class="card-header">
                <h2 id="alerts-heading" class="card-title">Low-stock alerts</h2>
                <a href="{{ route('low-stock.index') }}" class="link-action">View all →</a>
            </div>

            @if ($lowStockProducts->isEmpty())
                <x-empty-state title="All stocked up" message="No product is at or below its threshold." />
            @else
                <ul class="divide-y divide-slate-100">
                    @foreach ($lowStockProducts as $product)
                        <li class="flex items-center justify-between gap-3 px-5 py-3">
                            <div class="min-w-0">
                                <a href="{{ route('products.show', $product) }}" class="block truncate text-sm font-semibold text-slate-800 hover:text-indigo-700">{{ $product->name }}</a>
                                <span class="text-xs text-slate-500">{{ $product->category->name }} · threshold {{ $product->low_stock_threshold }}</span>
                            </div>
                            <x-stock-level :product="$product" />
                        </li>
                    @endforeach
                </ul>
            @endif
        </section>
    </div>
</x-app-layout>
