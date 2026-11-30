<?php

namespace App\Http\Controllers\Api;

use App\Enums\MovementReason;
use App\Enums\MovementType;
use App\Http\Controllers\Controller;
use App\Http\Requests\Api\ListStockMovementsRequest;
use App\Http\Requests\Api\StoreStockMovementRequest;
use App\Http\Resources\StockMovementResource;
use App\Models\Product;
use App\Models\StockMovement;
use App\Services\StockService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class StockMovementController extends Controller
{
    private const PER_PAGE = 15;

    public function index(ListStockMovementsRequest $request): AnonymousResourceCollection
    {
        $movements = StockMovement::query()
            ->with(['product', 'user'])
            ->forProduct($request->filled('product_id') ? $request->integer('product_id') : null)
            ->byUser($request->filled('user_id') ? $request->integer('user_id') : null)
            ->ofType($request->enum('type', MovementType::class))
            ->withReason($request->enum('reason', MovementReason::class))
            ->newestFirst()
            ->paginate((int) ($request->validated('per_page') ?? self::PER_PAGE))
            ->withQueryString();

        return StockMovementResource::collection($movements);
    }

    /**
     * The acting user always comes from the token, never from the payload.
     * Rule violations such as insufficient stock render as 422 responses.
     */
    public function store(StoreStockMovementRequest $request, StockService $stock): JsonResponse
    {
        $data = $request->validated();
        $product = Product::query()->findOrFail((int) $data['product_id']);

        $record = MovementType::from($data['type']) === MovementType::In ? $stock->stockIn(...) : $stock->stockOut(...);

        $result = $record(
            $product,
            $request->user(),
            (int) $data['quantity'],
            MovementReason::from($data['reason']),
            $data['note'] ?? null,
        );

        return StockMovementResource::make($result->movement->load(['product', 'user']))
            ->additional(['stock' => [
                'previous_quantity' => $result->previousQuantity,
                'new_quantity' => $result->newQuantity,
            ]])
            ->response()
            ->setStatusCode(201);
    }
}
