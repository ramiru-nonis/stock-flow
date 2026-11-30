<?php

namespace Tests\Feature;

use App\Livewire\StockHistoryTable;
use App\Models\Product;
use App\Models\StockMovement;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class StockHistoryTest extends TestCase
{
    use RefreshDatabase;

    public function test_only_the_owner_can_open_the_history(): void
    {
        $this->actingAs($this->staff())->get(route('stock-history.index'))->assertForbidden();
        $this->actingAs($this->owner())->get(route('stock-history.index'))->assertOk();
    }

    public function test_staff_cannot_load_the_history_component_directly(): void
    {
        Livewire::actingAs($this->staff())->test(StockHistoryTable::class)->assertForbidden();
    }

    public function test_staff_do_not_see_per_product_history(): void
    {
        $movement = StockMovement::factory()->create(['note' => 'audit-only-note']);

        $this->actingAs($this->staff())->get(route('products.show', $movement->product))
            ->assertOk()->assertDontSee('audit-only-note');

        $this->actingAs($this->owner())->get(route('products.show', $movement->product))
            ->assertOk()->assertSee('audit-only-note');
    }

    public function test_history_shows_the_full_audit_detail(): void
    {
        $user = User::factory()->create(['name' => 'Audit Person']);
        $product = Product::factory()->create(['name' => 'Audit Item', 'sku' => 'AUD-1']);
        StockMovement::factory()->out()->for($user)->for($product)->create(['quantity' => 7, 'note' => 'Sold at counter']);

        Livewire::actingAs($this->owner())->test(StockHistoryTable::class)
            ->assertSee(['Audit Item', 'AUD-1', 'Stock Out', 'Sale', 'Sold at counter', 'Audit Person']);
    }

    public function test_history_can_be_filtered(): void
    {
        $alice = User::factory()->create();
        $bob = User::factory()->create();

        $first = StockMovement::factory()->for($alice)->create(['note' => 'note-alpha']);
        StockMovement::factory()->out()->for($bob)->create(['note' => 'note-bravo']);

        Livewire::actingAs($this->owner())->test(StockHistoryTable::class)
            ->set('productId', (string) $first->product_id)
            ->assertSee('note-alpha')->assertDontSee('note-bravo')
            ->call('clearFilters')
            ->set('userId', (string) $bob->id)
            ->assertSee('note-bravo')->assertDontSee('note-alpha')
            ->call('clearFilters')
            ->set('type', 'in')
            ->assertSee('note-alpha')->assertDontSee('note-bravo')
            ->call('clearFilters')
            ->set('reason', 'sale')
            ->assertSee('note-bravo')->assertDontSee('note-alpha');
    }

    public function test_the_date_range_uses_the_shop_time_zone(): void
    {
        config(['shop.timezone' => 'Asia/Colombo']); // UTC+05:30

        // 20:00 UTC on 9 March is already 10 March in Colombo.
        StockMovement::factory()->create(['note' => 'late-evening', 'created_at' => '2026-03-09 20:00:00']);
        StockMovement::factory()->create(['note' => 'previous-day', 'created_at' => '2026-03-09 10:00:00']);

        Livewire::actingAs($this->owner())->test(StockHistoryTable::class)
            ->set('from', '2026-03-10')->set('to', '2026-03-10')
            ->assertSee('late-evening')->assertDontSee('previous-day')
            ->set('from', '2026-03-09')->set('to', '2026-03-09')
            ->assertSee('previous-day')->assertDontSee('late-evening')
            ->set('from', '2026-03-12')->set('to', '2026-03-01')
            ->assertSee('is after the');
    }

    public function test_malformed_filter_values_are_ignored(): void
    {
        StockMovement::factory()->create(['note' => 'still-visible']);

        Livewire::actingAs($this->owner())->test(StockHistoryTable::class)
            ->set('productId', '1; DROP TABLE users')
            ->set('type', 'sideways')
            ->set('from', '2026-02-31')
            ->set('to', 'yesterday')
            ->assertOk()
            ->assertSee('still-visible');
    }

    public function test_history_is_paginated(): void
    {
        StockMovement::factory()->count(20)->create();

        Livewire::actingAs($this->owner())->test(StockHistoryTable::class)
            ->assertViewHas('movements', fn ($movements) => $movements->count() === 15 && $movements->total() === 20);
    }

    public function test_deleted_products_remain_in_the_history(): void
    {
        $movement = StockMovement::factory()->create();
        $name = $movement->product->name;
        $movement->product->delete();

        Livewire::actingAs($this->owner())->test(StockHistoryTable::class)
            ->assertSee($name)
            ->assertSee('(deleted)');
    }
}
