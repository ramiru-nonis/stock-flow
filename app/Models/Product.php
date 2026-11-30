<?php

namespace App\Models;

use App\Observers\InventoryCacheObserver;
use Database\Factories\ProductFactory;
use Illuminate\Database\Eloquent\Attributes\ObservedBy;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

#[ObservedBy(InventoryCacheObserver::class)]
class Product extends Model
{
    /** @use HasFactory<ProductFactory> */
    use HasFactory;

    use SoftDeletes;

    /**
     * "quantity" is deliberately NOT mass assignable. It may only be changed by
     * App\Services\StockService, which also writes the audit record.
     */
    protected $fillable = [
        'category_id',
        'name',
        'sku',
        'description',
        'selling_price',
        'low_stock_threshold',
    ];

    protected $attributes = [
        'quantity' => 0,
        'low_stock_threshold' => 0,
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'category_id' => 'integer',
            'selling_price' => 'decimal:2',
            'quantity' => 'integer',
            'low_stock_threshold' => 'integer',
        ];
    }

    /** @return BelongsTo<Category, $this> */
    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }

    /** @return HasMany<StockMovement, $this> */
    public function stockMovements(): HasMany
    {
        return $this->hasMany(StockMovement::class);
    }

    /**
     * A product is low on stock when quantity <= low_stock_threshold.
     *
     * @param  Builder<Product>  $query
     */
    public function scopeLowStock(Builder $query): void
    {
        $query->whereColumn('products.quantity', '<=', 'products.low_stock_threshold');
    }

    /**
     * Match on product name or SKU. A blank term leaves the query untouched.
     *
     * @param  Builder<Product>  $query
     */
    public function scopeSearch(Builder $query, ?string $term): void
    {
        $term = trim((string) $term);

        if ($term === '') {
            return;
        }

        // Grouped so the OR cannot escape other constraints. Values are bound.
        $query->where(function (Builder $inner) use ($term): void {
            $inner->where('products.name', 'like', "%{$term}%")
                ->orWhere('products.sku', 'like', "%{$term}%");
        });
    }

    /** @param Builder<Product> $query */
    public function scopeInCategory(Builder $query, int|string|null $categoryId): void
    {
        if (filled($categoryId)) {
            $query->where('products.category_id', (int) $categoryId);
        }
    }

    /** Must stay consistent with scopeLowStock(). */
    public function isLowStock(): bool
    {
        return $this->quantity <= $this->low_stock_threshold;
    }
}
