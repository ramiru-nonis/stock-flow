{{-- Shared by create and edit. There is deliberately no quantity field. --}}
<div class="grid gap-5 sm:grid-cols-2">
    <div class="sm:col-span-2">
        <label for="name" class="form-label">Product name <span class="text-red-600" aria-hidden="true">*</span></label>
        <input id="name" name="name" type="text" maxlength="150" required class="form-control" value="{{ old('name', $product->name) }}">
        <x-input-error for="name" class="mt-1" />
    </div>

    <div>
        <label for="sku" class="form-label">SKU <span class="text-red-600" aria-hidden="true">*</span></label>
        <input id="sku" name="sku" type="text" maxlength="64" required class="form-control uppercase" value="{{ old('sku', $product->sku) }}" aria-describedby="sku-help">
        <p id="sku-help" class="mt-1 text-xs text-slate-500">Unique code: letters, numbers, dots, dashes, underscores.</p>
        <x-input-error for="sku" class="mt-1" />
    </div>

    <div>
        <label for="category_id" class="form-label">Category <span class="text-red-600" aria-hidden="true">*</span></label>
        <select id="category_id" name="category_id" required class="form-control">
            <option value="">Select a category</option>
            @foreach ($categories as $id => $name)
                <option value="{{ $id }}" @selected((string) old('category_id', $product->category_id) === (string) $id)>{{ $name }}</option>
            @endforeach
        </select>
        <x-input-error for="category_id" class="mt-1" />
    </div>

    <div class="sm:col-span-2">
        <label for="description" class="form-label">Description</label>
        <textarea id="description" name="description" rows="3" maxlength="2000" class="form-control">{{ old('description', $product->description) }}</textarea>
        <x-input-error for="description" class="mt-1" />
    </div>

    <div>
        <label for="selling_price" class="form-label">Selling price ({{ config('shop.currency.base') }}) <span class="text-red-600" aria-hidden="true">*</span></label>
        <input id="selling_price" name="selling_price" type="number" step="0.01" min="0" required class="form-control" value="{{ old('selling_price', $product->selling_price) }}">
        <x-input-error for="selling_price" class="mt-1" />
    </div>

    <div>
        <label for="low_stock_threshold" class="form-label">Low-stock threshold <span class="text-red-600" aria-hidden="true">*</span></label>
        <input id="low_stock_threshold" name="low_stock_threshold" type="number" step="1" min="0" required class="form-control" value="{{ old('low_stock_threshold', $product->low_stock_threshold) }}" aria-describedby="threshold-help">
        <p id="threshold-help" class="mt-1 text-xs text-slate-500">Flagged as low when quantity is at or below this number.</p>
        <x-input-error for="low_stock_threshold" class="mt-1" />
    </div>
</div>

<x-input-error for="quantity" class="mt-4" />
