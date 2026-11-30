<?php

namespace App\Livewire;

use App\Enums\MovementReason;
use App\Enums\MovementType;
use App\Exceptions\StockOperationException;
use App\Models\Product;
use App\Models\StockMovement;
use App\Services\StockService;
use App\Support\StockMovementRules;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Gate;
use Livewire\Attributes\Locked;
use Livewire\Component;

/**
 * Stock In / Stock Out form. It only handles input and feedback; all stock
 * rules live in StockService.
 */
class StockMovementForm extends Component
{
    private const PRODUCT_LIMIT = 50;

    /** Stock In or Stock Out. Locked: the browser cannot change it. */
    #[Locked]
    public MovementType $type;

    public string $search = '';

    // Named like the API fields so both share StockMovementRules.
    public string $product_id = '';

    public string $quantity = '';

    public string $reason = '';

    public string $note = '';

    public ?string $successMessage = null;

    public function boot(): void
    {
        Gate::authorize('create', StockMovement::class);
    }

    public function mount(MovementType $type, ?int $productId = null): void
    {
        $this->type = $type;

        if ($productId !== null && Product::query()->whereKey($productId)->exists()) {
            $this->product_id = (string) $productId;
        }
    }

    public function updated(): void
    {
        $this->successMessage = null;
    }

    public function updatedProductId(): void
    {
        $this->resetValidation();
    }

    public function save(StockService $stock): void
    {
        $this->successMessage = null;
        $type = $this->type;

        $data = $this->validate(
            StockMovementRules::for($type),
            StockMovementRules::messages(),
            StockMovementRules::attributes(),
        );

        $product = Product::query()->findOrFail((int) $data['product_id']);
        $operation = $type === MovementType::In ? $stock->stockIn(...) : $stock->stockOut(...);

        try {
            $result = $operation(
                $product,
                auth()->user(),
                (int) $data['quantity'],
                MovementReason::from($data['reason']),
                $data['note'] ?? null,
            );
        } catch (StockOperationException $e) {
            $this->addError($e->field, $e->getMessage());

            return;
        }

        $this->successMessage = "{$type->label()} recorded for {$product->name}: "
            ."{$result->previousQuantity} → {$result->newQuantity} units.";

        // The product stays selected so the new stock level is visible.
        $this->reset('quantity', 'reason', 'note');
    }

    public function render(): View
    {
        $selected = ctype_digit($this->product_id)
            ? Product::query()->with('category')->find((int) $this->product_id)
            : null;

        $products = Product::query()
            ->search($this->search)
            ->orderBy('name')
            ->limit(self::PRODUCT_LIMIT)
            ->get(['id', 'name', 'sku']);

        // Keep the current selection listed even when the search excludes it.
        if ($selected !== null && ! $products->contains('id', $selected->id)) {
            $products->prepend($selected);
        }

        return view('livewire.stock-movement-form', [
            'products' => $products,
            'selectedProduct' => $selected,
        ]);
    }
}
