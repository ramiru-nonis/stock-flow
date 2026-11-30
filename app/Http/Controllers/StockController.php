<?php

namespace App\Http\Controllers;

use App\Enums\MovementType;
use App\Models\StockMovement;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class StockController extends Controller
{
    /** Hosts the App\Livewire\StockMovementForm component. */
    public function create(Request $request): View
    {
        Gate::authorize('create', StockMovement::class);

        $productId = $request->query('product');

        return view('stock.create', [
            'type' => MovementType::from($request->route()->defaults['type']),
            // Optional preselection, e.g. /stock/in?product=5
            'productId' => is_string($productId) && ctype_digit($productId) ? (int) $productId : null,
        ]);
    }
}
