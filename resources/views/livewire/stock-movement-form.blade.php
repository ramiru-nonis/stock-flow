@php($isIn = $type === App\Enums\MovementType::In)

<form wire:submit="save" @class(['card max-w-2xl border-t-4 p-6', 'border-t-emerald-600' => $isIn, 'border-t-amber-600' => ! $isIn]) novalidate>
    <div class="mb-5"><x-movement-badge :type="$type" /></div>

    @if ($successMessage)
        <div role="status" class="mb-5 rounded-lg border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm font-medium text-emerald-800">
            {{ $successMessage }}
        </div>
    @endif

    <x-input-error for="user" class="mb-4" />

    <div class="space-y-5">
        <div>
            <label for="movement-search" class="form-label">Find product</label>
            <input id="movement-search" type="search" class="form-control" placeholder="Type a name or SKU to narrow the list"
                   wire:model.live.debounce.300ms="search" wire:keydown.enter.prevent>
        </div>

        <div>
            <label for="product_id" class="form-label">Product <span class="text-red-600" aria-hidden="true">*</span></label>
            <select id="product_id" class="form-control" wire:model.live="product_id" required>
                <option value="">Select a product</option>
                @foreach ($products as $option)
                    <option value="{{ $option->id }}" wire:key="option-{{ $option->id }}">{{ $option->name }} ({{ $option->sku }})</option>
                @endforeach
            </select>
            <x-input-error for="product_id" class="mt-1" />
        </div>

        {{-- Current stock is shown before the transaction is submitted. --}}
        <div aria-live="polite">
            @if ($selectedProduct)
                <div class="flex flex-wrap items-center justify-between gap-3 rounded-lg bg-slate-50 px-4 py-3">
                    <div>
                        <p class="text-xs font-medium uppercase tracking-wide text-slate-500">Current stock</p>
                        <p class="text-2xl font-bold text-slate-900">{{ number_format($selectedProduct->quantity) }} <span class="text-sm font-medium text-slate-500">units</span></p>
                        <p class="text-xs text-slate-500">{{ $selectedProduct->category->name }} · low-stock threshold {{ $selectedProduct->low_stock_threshold }}</p>
                    </div>
                    <x-stock-level :product="$selectedProduct" />
                </div>
            @endif
        </div>

        <div class="grid gap-5 sm:grid-cols-2">
            <div>
                <label for="quantity" class="form-label">Quantity <span class="text-red-600" aria-hidden="true">*</span></label>
                <input id="quantity" type="number" min="1" step="1" inputmode="numeric" class="form-control" wire:model="quantity" required>
                <x-input-error for="quantity" class="mt-1" />
            </div>

            <div>
                <label for="reason" class="form-label">Reason <span class="text-red-600" aria-hidden="true">*</span></label>
                <select id="reason" class="form-control" wire:model="reason" required>
                    <option value="">Select a reason</option>
                    @foreach ($type->reasons() as $option)
                        <option value="{{ $option->value }}">{{ $option->label() }}</option>
                    @endforeach
                </select>
                <x-input-error for="reason" class="mt-1" />
            </div>
        </div>

        <div>
            <label for="note" class="form-label">Note (optional)</label>
            <textarea id="note" rows="3" maxlength="500" class="form-control" wire:model="note"
                      placeholder="{{ $isIn ? 'e.g. Supplier delivery, invoice number' : 'e.g. Counter sale, bottle broken' }}"></textarea>
            <x-input-error for="note" class="mt-1" />
        </div>
    </div>

    <div class="mt-6 flex justify-end">
        {{-- Disabled while saving, which also prevents double submission. --}}
        <button type="submit" class="{{ $isIn ? 'btn-stock-in' : 'btn-stock-out' }}" wire:loading.attr="disabled" wire:target="save">
            <span wire:loading.remove wire:target="save">Record {{ $type->label() }}</span>
            <span wire:loading wire:target="save">Saving…</span>
        </button>
    </div>
</form>
