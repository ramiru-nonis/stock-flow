<?php

namespace App\Models;

use App\Enums\MovementReason;
use App\Enums\MovementType;
use Carbon\CarbonInterface;
use Database\Factories\StockMovementFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use LogicException;

/**
 * A permanent audit record. Rows are only ever created (by StockService);
 * updating or deleting one through Eloquent is refused.
 */
class StockMovement extends Model
{
    /** @use HasFactory<StockMovementFactory> */
    use HasFactory;

    protected $fillable = [
        'type',
        'reason',
        'quantity',
        'note',
    ];

    protected static function booted(): void
    {
        static::updating(function (): never {
            throw new LogicException('Stock movements are permanent audit records and cannot be changed.');
        });

        static::deleting(function (): never {
            throw new LogicException('Stock movements are permanent audit records and cannot be deleted.');
        });
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'type' => MovementType::class,
            'reason' => MovementReason::class,
            'quantity' => 'integer',
        ];
    }

    /**
     * Includes soft-deleted products so history never loses its subject.
     *
     * @return BelongsTo<Product, $this>
     */
    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class)->withTrashed();
    }

    /** @return BelongsTo<User, $this> */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * Newest first. The id breaks ties between rows created in the same second.
     *
     * @param  Builder<StockMovement>  $query
     */
    public function scopeNewestFirst(Builder $query): void
    {
        $query->orderByDesc('created_at')->orderByDesc('id');
    }

    /** @param Builder<StockMovement> $query */
    public function scopeForProduct(Builder $query, ?int $productId): void
    {
        if ($productId !== null) {
            $query->where('product_id', $productId);
        }
    }

    /** @param Builder<StockMovement> $query */
    public function scopeByUser(Builder $query, ?int $userId): void
    {
        if ($userId !== null) {
            $query->where('user_id', $userId);
        }
    }

    /** @param Builder<StockMovement> $query */
    public function scopeOfType(Builder $query, ?MovementType $type): void
    {
        if ($type !== null) {
            $query->where('type', $type);
        }
    }

    /** @param Builder<StockMovement> $query */
    public function scopeWithReason(Builder $query, ?MovementReason $reason): void
    {
        if ($reason !== null) {
            $query->where('reason', $reason);
        }
    }

    /**
     * Inclusive range. Bounds must already be converted to UTC.
     *
     * @param  Builder<StockMovement>  $query
     */
    public function scopeCreatedBetween(Builder $query, ?CarbonInterface $from, ?CarbonInterface $to): void
    {
        if ($from !== null) {
            $query->where('created_at', '>=', $from);
        }

        if ($to !== null) {
            $query->where('created_at', '<=', $to);
        }
    }
}
