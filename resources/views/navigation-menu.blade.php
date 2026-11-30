@php
    // Links are filtered by the same policies that protect the routes. Hiding a
    // link is a convenience only: the server refuses the request either way.
    $links = [
        ['route' => 'dashboard', 'active' => 'dashboard', 'label' => 'Dashboard', 'icon' => 'home', 'show' => true],
        ['route' => 'products.index', 'active' => 'products.*', 'label' => 'Products', 'icon' => 'box', 'show' => auth()->user()->can('viewAny', App\Models\Product::class)],
        ['route' => 'categories.index', 'active' => 'categories.*', 'label' => 'Categories', 'icon' => 'tag', 'show' => auth()->user()->can('viewAny', App\Models\Category::class)],
        ['route' => 'stock.in', 'active' => 'stock.in', 'label' => 'Stock In', 'icon' => 'in', 'show' => auth()->user()->can('create', App\Models\StockMovement::class)],
        ['route' => 'stock.out', 'active' => 'stock.out', 'label' => 'Stock Out', 'icon' => 'out', 'show' => auth()->user()->can('create', App\Models\StockMovement::class)],
        ['route' => 'low-stock.index', 'active' => 'low-stock.*', 'label' => 'Low Stock', 'icon' => 'alert', 'show' => auth()->user()->can('viewAny', App\Models\Product::class)],
    ];

    $ownerLinks = [
        ['route' => 'stock-history.index', 'active' => 'stock-history.*', 'label' => 'Stock History', 'icon' => 'clock', 'show' => auth()->user()->can('viewAny', App\Models\StockMovement::class)],
        ['route' => 'staff.index', 'active' => 'staff.*', 'label' => 'Staff Management', 'icon' => 'users', 'show' => auth()->user()->can('viewAny', App\Models\User::class)],
    ];

    $groups = array_filter([
        'Shop' => array_filter($links, fn ($link) => $link['show']),
        'Owner' => array_filter($ownerLinks, fn ($link) => $link['show']),
    ]);
@endphp

<div x-data="{ open: false }" @keydown.escape.window="open = false">
    <!-- Mobile top bar -->
    <div class="sticky top-0 z-30 flex h-14 items-center justify-between bg-slate-900 px-4 lg:hidden">
        <a href="{{ route('dashboard') }}" class="flex items-center gap-2 font-semibold text-white">
            <x-application-mark class="size-7" />
            {{ config('app.name') }}
        </a>

        <button type="button" @click="open = ! open" :aria-expanded="open.toString()" aria-controls="sidebar"
                class="rounded-md p-2 text-slate-300 hover:bg-slate-800 hover:text-white focus:outline-none focus:ring-2 focus:ring-indigo-400">
            <span class="sr-only">Toggle navigation</span>
            <svg class="size-6" fill="none" viewBox="0 0 24 24" stroke="currentColor" aria-hidden="true">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 12h16M4 18h16" />
            </svg>
        </button>
    </div>

    <div x-show="open" x-cloak @click="open = false" class="fixed inset-0 z-30 bg-slate-900/50 lg:hidden" aria-hidden="true"></div>

    <!-- Sidebar -->
    <aside id="sidebar"
           class="fixed inset-y-0 start-0 z-40 flex w-64 -translate-x-full flex-col bg-slate-900 transition-transform duration-200 lg:translate-x-0"
           :class="{ '!translate-x-0': open }">
        <div class="flex h-16 shrink-0 items-center gap-3 border-b border-slate-800 px-5">
            <x-application-mark class="size-8" />
            <span class="text-lg font-bold text-white">{{ config('app.name') }}</span>
        </div>

        <nav class="flex-1 space-y-6 overflow-y-auto px-3 py-4" aria-label="Main">
            @foreach ($groups as $heading => $items)
                <div>
                    <p class="px-3 pb-2 text-xs font-semibold uppercase tracking-wider text-slate-500">{{ $heading }}</p>

                    <ul class="space-y-1">
                        @foreach ($items as $link)
                            @php($isActive = request()->routeIs($link['active']))
                            <li>
                                <a href="{{ route($link['route']) }}" @if ($isActive) aria-current="page" @endif
                                   @class([
                                       'flex items-center gap-3 rounded-lg px-3 py-2 text-sm font-medium transition focus:outline-none focus:ring-2 focus:ring-indigo-400',
                                       'bg-indigo-600 text-white' => $isActive,
                                       'text-slate-300 hover:bg-slate-800 hover:text-white' => ! $isActive,
                                   ])>
                                    <x-nav-icon :name="$link['icon']" class="size-5 shrink-0" />
                                    {{ $link['label'] }}
                                </a>
                            </li>
                        @endforeach
                    </ul>
                </div>
            @endforeach
        </nav>

        <!-- Account -->
        <div class="shrink-0 border-t border-slate-800 p-4">
            <p class="truncate text-sm font-semibold text-white">{{ Auth::user()->name }}</p>
            <p class="truncate text-xs text-slate-400">{{ Auth::user()->email }}</p>
            <span class="mt-2 inline-block rounded-full bg-slate-800 px-2.5 py-0.5 text-xs font-semibold text-indigo-300">
                {{ Auth::user()->role->label() }}
            </span>

            <div class="mt-3 space-y-1 text-sm">
                <a href="{{ route('profile.show') }}" class="block rounded px-1 py-1 text-slate-300 hover:text-white focus:outline-none focus:ring-2 focus:ring-indigo-400">Profile</a>

                @if (Laravel\Jetstream\Jetstream::hasApiFeatures())
                    <a href="{{ route('api-tokens.index') }}" class="block rounded px-1 py-1 text-slate-300 hover:text-white focus:outline-none focus:ring-2 focus:ring-indigo-400">API Tokens</a>
                @endif

                <form method="POST" action="{{ route('logout') }}">
                    @csrf
                    <button type="submit" class="block w-full rounded px-1 py-1 text-start text-slate-300 hover:text-white focus:outline-none focus:ring-2 focus:ring-indigo-400">
                        Log Out
                    </button>
                </form>
            </div>
        </div>
    </aside>
</div>
