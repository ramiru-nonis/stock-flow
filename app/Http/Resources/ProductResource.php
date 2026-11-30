<?php

namespace App\Http\Resources;

use App\Models\Product;
use App\Services\ExchangeRateService;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin Product */
class ProductResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        // Scoped service: the rate is resolved once for the whole collection.
        $converted = app(ExchangeRateService::class)->convert($this->selling_price);

        return [
            'id' => $this->id,
            'name' => $this->name,
            'sku' => $this->sku,
            'description' => $this->description,
            'category' => CategoryResource::make($this->whenLoaded('category')),
            'price' => [
                'amount' => $this->selling_price,
                'currency' => config('shop.currency.base'),
            ],
            // Approximate and calculated on the fly; null if no rate is available.
            'converted_price' => $converted === null ? null : [
                'amount' => number_format($converted, 2, '.', ''),
                'currency' => config('shop.currency.display'),
            ],
            'quantity' => $this->quantity,
            'low_stock_threshold' => $this->low_stock_threshold,
            'is_low_stock' => $this->isLowStock(),
            'updated_at' => $this->updated_at?->toIso8601String(),
        ];
    }
}
