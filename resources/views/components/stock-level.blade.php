@props(['product'])

@if ($product->quantity === 0)
    <span class="badge bg-red-50 text-red-800 ring-red-600/30">0 · Out of stock</span>
@elseif ($product->isLowStock())
    <span class="badge bg-amber-50 text-amber-800 ring-amber-600/30">{{ number_format($product->quantity) }} · Low</span>
@else
    <span class="badge bg-slate-100 text-slate-700 ring-slate-500/20">{{ number_format($product->quantity) }} in stock</span>
@endif
