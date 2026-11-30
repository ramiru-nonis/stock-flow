<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreProductRequest;
use App\Http\Requests\UpdateProductRequest;
use App\Models\Category;
use App\Models\Product;
use App\Models\StockMovement;
use App\Services\ExchangeRateService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

/** Authorization: see the "can" middleware in routes/web.php and the Form Requests. */
class ProductController extends Controller
{
    /** The list itself is the App\Livewire\ProductTable component. */
    public function index(): View
    {
        return view('products.index');
    }

    public function create(): View
    {
        return view('products.create', [
            'product' => new Product,
            'categories' => Category::query()->orderBy('name')->pluck('name', 'id'),
        ]);
    }

    public function store(StoreProductRequest $request): RedirectResponse
    {
        $product = Product::create($request->validated());

        return redirect()
            ->route('products.show', $product)
            ->with('success', "{$product->name} was added with 0 stock. Use Stock In to record the opening quantity.");
    }

    public function show(Product $product, ExchangeRateService $exchangeRates): View
    {
        $product->load('category');

        return view('products.show', [
            'product' => $product,
            'usdRate' => $exchangeRates->getRate(),
            // Per-product history is part of the owner-only audit feature.
            'movements' => Gate::allows('viewAny', StockMovement::class)
                ? $product->stockMovements()->with('user')->newestFirst()->limit(10)->get()
                : null,
        ]);
    }

    public function edit(Product $product): View
    {
        return view('products.edit', [
            'product' => $product,
            'categories' => Category::query()->orderBy('name')->pluck('name', 'id'),
        ]);
    }

    public function update(UpdateProductRequest $request, Product $product): RedirectResponse
    {
        $product->update($request->validated());

        return redirect()
            ->route('products.show', $product)
            ->with('success', "{$product->name} was updated.");
    }

    /** Soft delete: the row stays so the stock history remains complete. */
    public function destroy(Product $product): RedirectResponse
    {
        $product->delete();

        return redirect()
            ->route('products.index')
            ->with('success', "{$product->name} was deleted. Its stock history has been kept.");
    }
}
