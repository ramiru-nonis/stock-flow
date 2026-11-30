<?php

namespace App\Http\Requests\Api;

use App\Enums\MovementType;
use App\Models\StockMovement;
use App\Support\StockMovementRules;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreStockMovementRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('create', StockMovement::class);
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        $type = $this->input('type');

        return [
            'type' => ['required', 'string', Rule::enum(MovementType::class)],
            ...StockMovementRules::for(is_string($type) ? MovementType::tryFrom($type) : null),
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return StockMovementRules::messages();
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return StockMovementRules::attributes();
    }
}
