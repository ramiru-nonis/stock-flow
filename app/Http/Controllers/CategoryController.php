<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreCategoryRequest;
use App\Http\Requests\UpdateCategoryRequest;
use App\Models\Category;
use Illuminate\Database\QueryException;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class CategoryController extends Controller
{
    public function index(): View
    {
        return view('categories.index', [
            'categories' => Category::query()
                ->withCount('products')
                ->orderBy('name')
                ->paginate(config('shop.per_page')),
        ]);
    }

    public function create(): View
    {
        return view('categories.create', ['category' => new Category]);
    }

    public function store(StoreCategoryRequest $request): RedirectResponse
    {
        $category = Category::create($request->validated());

        return redirect()->route('categories.index')->with('success', "Category \"{$category->name}\" was added.");
    }

    public function edit(Category $category): View
    {
        return view('categories.edit', ['category' => $category]);
    }

    public function update(UpdateCategoryRequest $request, Category $category): RedirectResponse
    {
        $category->update($request->validated());

        return redirect()->route('categories.index')->with('success', "Category \"{$category->name}\" was updated.");
    }

    public function destroy(Category $category): RedirectResponse
    {
        // Deleted (archived) products count too: their history needs the category.
        $productCount = $category->products()->withTrashed()->count();

        if ($productCount > 0) {
            return redirect()->route('categories.index')->with(
                'error',
                "\"{$category->name}\" cannot be deleted: {$productCount} product(s), including any deleted ones kept for history, still belong to it.",
            );
        }

        try {
            $category->delete();
        } catch (QueryException $e) {
            // A product may have been added since the check above; the foreign
            // key (restrictOnDelete) is the final guarantee. 23000 = integrity.
            if ($e->getCode() !== '23000') {
                throw $e;
            }

            return redirect()->route('categories.index')
                ->with('error', "\"{$category->name}\" is now in use and cannot be deleted.");
        }

        return redirect()->route('categories.index')->with('success', "Category \"{$category->name}\" was deleted.");
    }
}
