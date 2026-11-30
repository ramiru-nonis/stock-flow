<?php

namespace App\Exceptions;

use DomainException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * A stock rule was broken. The message is written for end users and is safe to
 * display. API requests receive a 422 in the standard validation shape.
 */
class StockOperationException extends DomainException
{
    public function __construct(string $message, public readonly string $field = 'quantity')
    {
        parent::__construct($message);
    }

    /**
     * A refused stock operation is an expected user mistake, not a fault in the
     * application, so it is not written to the error log. Returning anything
     * other than false tells Laravel the exception has been dealt with.
     */
    public function report(): bool
    {
        return true;
    }

    /** Returning false falls back to Laravel's default rendering. */
    public function render(Request $request): JsonResponse|false
    {
        if (! $request->is('api/*') && ! $request->expectsJson()) {
            return false;
        }

        return response()->json([
            'message' => $this->getMessage(),
            'errors' => [$this->field => [$this->getMessage()]],
        ], 422);
    }
}
