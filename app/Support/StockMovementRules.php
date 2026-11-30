<?php

namespace App\Support;

use App\Enums\MovementType;
use Illuminate\Validation\Rule;

/**
 * Validation rules for recording stock. Used by both the Livewire form and the
 * API Form Request, so the two entry points cannot drift apart.
 */
class StockMovementRules
{
    /**
     * @param  MovementType|null  $type  null when the submitted type is itself invalid
     * @return array<string, mixed>
     */
    public static function for(?MovementType $type): array
    {
        return [
            'product_id' => [
                'bail', 'required', 'integer',
                // Soft-deleted products cannot receive new movements.
                Rule::exists('products', 'id')->whereNull('deleted_at'),
            ],
            'quantity' => ['required', 'integer', 'min:1', 'max:'.config('shop.max_movement_quantity')],
            'reason' => [
                'required', 'string',
                Rule::in(array_column($type?->reasons() ?? [], 'value')),
            ],
            'note' => ['nullable', 'string', 'max:500'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public static function messages(): array
    {
        return [
            'product_id.required' => 'Select a product.',
            'product_id.exists' => 'The selected product is not available.',
            'reason.required' => 'Select a reason.',
            'reason.in' => 'That reason is not valid for this movement type.',
        ];
    }

    /**
     * @return array<string, string>
     */
    public static function attributes(): array
    {
        return ['product_id' => 'product'];
    }
}
