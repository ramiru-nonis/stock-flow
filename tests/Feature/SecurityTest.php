<?php

namespace Tests\Feature;

use App\Models\Product;
use App\Models\User;
use Database\Seeders\DemoShopSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SecurityTest extends TestCase
{
    use RefreshDatabase;

    public function test_security_headers_are_sent(): void
    {
        $this->get('/login')
            ->assertHeader('X-Content-Type-Options', 'nosniff')
            ->assertHeader('X-Frame-Options', 'DENY')
            ->assertHeader('Referrer-Policy', 'strict-origin-when-cross-origin')
            ->assertHeaderMissing('Strict-Transport-Security');

        $this->get('https://localhost/login')->assertHeader('Strict-Transport-Security');
    }

    public function test_every_state_changing_web_form_includes_a_csrf_token(): void
    {
        $this->actingAs($this->owner())->get(route('products.create'))->assertSee('name="_token"', false);
        $this->get(route('staff.create'))->assertSee('name="_token"', false);
        $this->get(route('categories.create'))->assertSee('name="_token"', false);
    }

    public function test_sensitive_user_fields_are_never_serialised(): void
    {
        $user = User::factory()->create();

        $this->assertEmpty(array_intersect(
            ['password', 'remember_token', 'two_factor_secret', 'two_factor_recovery_codes'],
            array_keys($user->toArray()),
        ));
    }

    public function test_demo_data_is_never_seeded_in_production(): void
    {
        $this->app->detectEnvironment(fn () => 'production');

        $this->app->make(DemoShopSeeder::class)->setContainer($this->app)->__invoke();

        $this->assertDatabaseCount('users', 0);
    }

    public function test_the_demo_seeder_produces_stock_that_matches_its_audit_trail(): void
    {
        $this->seed(DemoShopSeeder::class);
        $this->seed(DemoShopSeeder::class); // running twice must add nothing

        $products = Product::query()
            ->withSum(['stockMovements as total_in' => fn ($q) => $q->where('type', 'in')], 'quantity')
            ->withSum(['stockMovements as total_out' => fn ($q) => $q->where('type', 'out')], 'quantity')
            ->get();

        $this->assertCount(16, $products);

        foreach ($products as $product) {
            $this->assertSame($product->quantity, (int) $product->total_in - (int) $product->total_out, $product->sku);
        }

        $this->assertDatabaseCount('stock_movements', 33);
        $this->assertGreaterThan(0, Product::query()->lowStock()->count());
    }
}
