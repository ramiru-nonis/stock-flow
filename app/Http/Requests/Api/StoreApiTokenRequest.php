<?php

namespace App\Http\Requests\Api;

use App\Enums\ApiAbility;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreApiTokenRequest extends FormRequest
{
    /** Public endpoint: the credentials themselves are the authorization. */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'email' => ['required', 'string', 'email'],
            'password' => ['required', 'string'],
            'device_name' => ['required', 'string', 'max:100'],
            // Optional: ask for less than the full set (least privilege).
            'abilities' => ['sometimes', 'array', 'min:1'],
            'abilities.*' => ['string', 'distinct', Rule::in(ApiAbility::values())],
        ];
    }
}
