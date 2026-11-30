<?php

namespace App\Livewire;

use App\Models\Category;
use App\Models\Product;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Gate;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

class LowStockTable extends Component
{
    use WithPagination;

    #[Url(except: '')]
    public string $search = '';

    #[Url(as: 'category', except: '')]
    public string $categoryId = '';

    #[Url(as: 'out', except: false)]
    public bool $outOfStockOnly = false;

    public function boot(): void
    {
        Gate::authorize('viewAny', Product::class);
    }

    public function updated(string $property): void
    {
        if (in_array($property, ['search', 'categoryId', 'outOfStockOnly'], true)) {
            $this->resetPage();
        }
    }

    public function clearFilters(): void
    {
        $this->reset('search', 'categoryId', 'outOfStockOnly');
        $this->resetPage();
    }

    public function render(): View
    {
        return view('livewire.low-stock-table', [
            'products' => Product::query()
                ->lowStock()
                ->with('category')
                ->search($this->search)
                ->inCategory($this->categoryId)
                ->when($this->outOfStockOnly, fn ($query) => $query->where('quantity', 0))
                ->orderBy('quantity')
                ->orderBy('name')
                ->paginate(config('shop.per_page')),
            'categories' => Category::query()->orderBy('name')->pluck('name', 'id'),
        ]);
    }
}
