<?php

namespace App\Livewire;

use App\Models\Category;
use App\Models\Product;
use App\Services\ExchangeRateService;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Gate;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

/** Live product search and category filtering. */
class ProductTable extends Component
{
    use WithPagination;

    #[Url(except: '')]
    public string $search = '';

    #[Url(as: 'category', except: '')]
    public string $categoryId = '';

    /** boot() runs on every request, including Livewire updates. */
    public function boot(): void
    {
        Gate::authorize('viewAny', Product::class);
    }

    public function updated(string $property): void
    {
        if (in_array($property, ['search', 'categoryId'], true)) {
            $this->resetPage();
        }
    }

    public function clearFilters(): void
    {
        $this->reset('search', 'categoryId');
        $this->resetPage();
    }

    public function render(ExchangeRateService $exchangeRates): View
    {
        return view('livewire.product-table', [
            'products' => Product::query()
                ->with('category')
                ->search($this->search)
                ->inCategory($this->categoryId)
                ->orderBy('name')
                ->paginate(config('shop.per_page')),
            'categories' => Category::query()->orderBy('name')->pluck('name', 'id'),
            // Resolved once and reused for every row on the page.
            'usdRate' => $exchangeRates->getRate(),
        ]);
    }
}
