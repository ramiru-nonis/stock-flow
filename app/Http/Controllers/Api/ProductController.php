<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\ListProductsRequest;
use App\Http\Resources\ProductResource;
use App\Models\Product;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class ProductController extends Controller
{
    private const PER_PAGE = 15;

    public function index(ListProductsRequest $request): AnonymousResourceCollection
    {
        return $this->paginated($request, Product::query()->orderBy('name'));
    }

    public function lowStock(ListProductsRequest $request): AnonymousResourceCollection
    {
        return $this->paginated($request, Product::query()->lowStock()->orderBy('quantity')->orderBy('name'));
    }

    public function show(Product $product): ProductResource
    {
        return ProductResource::make($product->load('category'));
    }

    /** @param Builder<Product> $query */
    private function paginated(ListProductsRequest $request, $query): AnonymousResourceCollection
    {
        $products = $query
            ->with('category')
            ->search($request->validated('search'))
            ->inCategory($request->validated('category_id'))
            ->paginate((int) ($request->validated('per_page') ?? self::PER_PAGE))
            ->withQueryString();

        return ProductResource::collection($products);
    }
}
