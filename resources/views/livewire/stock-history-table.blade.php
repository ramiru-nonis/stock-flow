<div class="card">
    <div class="grid gap-3 border-b border-slate-200 p-4 sm:grid-cols-2 lg:grid-cols-3">
        <div>
            <label for="h-product" class="form-label">Product</label>
            <select id="h-product" class="form-control" wire:model.live="productId">
                <option value="">All products</option>
                @foreach ($products as $product)
                    <option value="{{ $product->id }}">{{ $product->name }} ({{ $product->sku }}){{ $product->trashed() ? ' – deleted' : '' }}</option>
                @endforeach
            </select>
        </div>

        <div>
            <label for="h-user" class="form-label">User</label>
            <select id="h-user" class="form-control" wire:model.live="userId">
                <option value="">All users</option>
                @foreach ($users as $user)
                    <option value="{{ $user->id }}">{{ $user->name }}{{ $user->is_active ? '' : ' – deactivated' }}</option>
                @endforeach
            </select>
        </div>

        <div>
            <label for="h-type" class="form-label">Movement type</label>
            <select id="h-type" class="form-control" wire:model.live="type">
                <option value="">All types</option>
                @foreach ($types as $option)
                    <option value="{{ $option->value }}">{{ $option->label() }}</option>
                @endforeach
            </select>
        </div>

        <div>
            <label for="h-reason" class="form-label">Reason</label>
            <select id="h-reason" class="form-control" wire:model.live="reason">
                <option value="">All reasons</option>
                @foreach ($reasons as $option)
                    <option value="{{ $option->value }}">{{ $option->label() }}</option>
                @endforeach
            </select>
        </div>

        <div>
            <label for="h-from" class="form-label">From date</label>
            <input id="h-from" type="date" class="form-control" wire:model.live="from">
        </div>

        <div>
            <label for="h-to" class="form-label">To date</label>
            <input id="h-to" type="date" class="form-control" wire:model.live="to">
        </div>
    </div>

    <div class="flex flex-wrap items-center justify-between gap-2 px-4 py-3">
        <p class="text-sm text-slate-500">
            {{ number_format($movements->total()) }} {{ Str::plural('movement', $movements->total()) }}
            <span wire:loading.delay role="status" class="ms-2 text-indigo-700">Filtering…</span>
        </p>
        <button type="button" class="btn-secondary btn-sm" wire:click="clearFilters">Clear filters</button>
    </div>

    @if ($invalidRange)
        <p role="alert" class="px-4 pb-3 text-sm text-red-700">The “From” date is after the “To” date, so nothing can match.</p>
    @endif

    @if ($movements->isEmpty())
        <x-empty-state title="No movements match these filters" />
    @else
        <div class="table-wrap" wire:loading.class="opacity-50">
            <table class="table">
                <thead>
                    <tr>
                        <th scope="col">Date / time</th>
                        <th scope="col">Product</th>
                        <th scope="col">SKU</th>
                        <th scope="col">Type</th>
                        <th scope="col">Reason</th>
                        <th scope="col">Qty</th>
                        <th scope="col">Note</th>
                        <th scope="col">Performed by</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($movements as $movement)
                        <tr wire:key="movement-{{ $movement->id }}">
                            <td><x-datetime :value="$movement->created_at" /></td>
                            <td class="font-medium">
                                {{ $movement->product->name }}
                                @if ($movement->product->trashed())
                                    <span class="text-xs text-slate-400">(deleted)</span>
                                @endif
                            </td>
                            <td>{{ $movement->product->sku }}</td>
                            <td><x-movement-badge :type="$movement->type" /></td>
                            <td>{{ $movement->reason->label() }}</td>
                            <td class="font-semibold">{{ number_format($movement->quantity) }}</td>
                            <td class="max-w-xs break-words">{{ $movement->note ?? '—' }}</td>
                            <td>
                                {{ $movement->user->name }}
                                @unless ($movement->user->is_active)
                                    <span class="text-xs text-slate-400">(deactivated)</span>
                                @endunless
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>

        <div class="border-t border-slate-200 px-4 py-3">{{ $movements->links() }}</div>
    @endif
</div>
