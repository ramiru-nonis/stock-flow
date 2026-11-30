<?php

namespace App\Livewire;

use App\Enums\MovementReason;
use App\Enums\MovementType;
use App\Models\Product;
use App\Models\StockMovement;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Gate;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

/** Owner-only audit history with dynamic filters. */
class StockHistoryTable extends Component
{
    use WithPagination;

    private const FILTERS = ['productId', 'userId', 'type', 'reason', 'from', 'to'];

    #[Url(as: 'product', except: '')]
    public string $productId = '';

    #[Url(as: 'user', except: '')]
    public string $userId = '';

    #[Url(except: '')]
    public string $type = '';

    #[Url(except: '')]
    public string $reason = '';

    /** Dates are entered in the shop's time zone (Y-m-d). */
    #[Url(except: '')]
    public string $from = '';

    #[Url(except: '')]
    public string $to = '';

    /** Enforced on every request, so a crafted Livewire call is refused too. */
    public function boot(): void
    {
        Gate::authorize('viewAny', StockMovement::class);
    }

    public function updated(string $property): void
    {
        if (in_array($property, self::FILTERS, true)) {
            $this->resetPage();
        }
    }

    public function clearFilters(): void
    {
        $this->reset(self::FILTERS);
        $this->resetPage();
    }

    public function render(): View
    {
        $from = $this->parseDate($this->from);
        $to = $this->parseDate($this->to);

        // Filtering and paging happen in the database: only one page of rows is
        // ever loaded. Unrecognised filter values are ignored.
        $movements = StockMovement::query()
            ->with(['product', 'user'])
            ->forProduct($this->parseId($this->productId))
            ->byUser($this->parseId($this->userId))
            ->ofType(MovementType::tryFrom($this->type))
            ->withReason(MovementReason::tryFrom($this->reason))
            ->createdBetween($from?->startOfDay()->utc(), $to?->endOfDay()->utc())
            ->newestFirst()
            ->paginate(15);

        return view('livewire.stock-history-table', [
            'movements' => $movements,
            'products' => Product::withTrashed()->orderBy('name')->get(['id', 'name', 'sku', 'deleted_at']),
            // Everyone who could appear in history, including deactivated staff.
            'users' => User::query()->orderBy('name')->get(['id', 'name', 'is_active']),
            'types' => MovementType::cases(),
            'reasons' => MovementReason::cases(),
            'invalidRange' => $from !== null && $to !== null && $from->gt($to),
        ]);
    }

    private function parseId(string $value): ?int
    {
        return ctype_digit($value) ? (int) $value : null;
    }

    private function parseDate(string $value): ?CarbonImmutable
    {
        if (! preg_match('/^\d{4}-\d{2}-\d{2}$/', $value)) {
            return null;
        }

        [$year, $month, $day] = array_map('intval', explode('-', $value));

        return checkdate($month, $day, $year)
            ? CarbonImmutable::createFromDate($year, $month, $day, config('shop.timezone'))
            : null;
    }
}
