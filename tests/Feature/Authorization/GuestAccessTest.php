<?php

namespace Tests\Feature\Authorization;

use App\Models\Product;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class GuestAccessTest extends TestCase
{
    use RefreshDatabase;

    /** @return array<string, array{string, string}> */
    public static function protectedRoutes(): array
    {
        return [
            'dashboard' => ['get', '/dashboard'],
            'products' => ['get', '/products'],
            'add product' => ['get', '/products/create'],
            'store product' => ['post', '/products'],
            'categories' => ['get', '/categories'],
            'store category' => ['post', '/categories'],
            'stock in' => ['get', '/stock/in'],
            'stock out' => ['get', '/stock/out'],
            'low stock' => ['get', '/low-stock'],
            'stock history' => ['get', '/stock-history'],
            'staff' => ['get', '/staff'],
            'store staff' => ['post', '/staff'],
            'profile' => ['get', '/user/profile'],
            'api tokens page' => ['get', '/user/api-tokens'],
        ];
    }

    #[DataProvider('protectedRoutes')]
    public function test_guests_are_sent_to_the_login_page(string $method, string $uri): void
    {
        $this->{$method}($uri)->assertRedirect(route('login'));
    }

    public function test_guests_cannot_delete_a_product(): void
    {
        $product = Product::factory()->create();

        $this->delete(route('products.destroy', $product))->assertRedirect(route('login'));

        $this->assertNotSoftDeleted($product);
    }
}
