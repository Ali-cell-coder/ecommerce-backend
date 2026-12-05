<?php

namespace Tests\Feature;

use App\Models\Cart;
use App\Models\City;
use App\Models\District;
use App\Models\Product;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class OrderInsufficientStockTest extends TestCase
{
    use RefreshDatabase;

    public function test_order_is_rejected_when_cart_quantity_exceeds_product_stock(): void
    {
        $user = User::query()->create([
            'first_name' => 'Ali',
            'last_name' => 'Oz',
            'email' => 'order-stock@example.com',
            'phone' => '5550000001',
            'password' => 'password',
        ]);

        $city = City::query()->create([
            'name' => 'Istanbul',
        ]);

        $district = District::query()->create([
            'city_id' => $city->id,
            'name' => 'Kadikoy',
        ]);

        $product = Product::query()->create([
            'name' => 'Test Product',
            'slug' => 'test-product',
            'sku' => 'SKU-STOCK-1',
            'price' => 100,
            'tax_rate' => 18,
            'stock' => 2,
        ]);

        $cart = Cart::query()->create([
            'user_id' => $user->id,
        ]);

        $cart->items()->create([
            'product_id' => $product->id,
            'quantity' => 5,
        ]);

        Sanctum::actingAs($user);

        $response = $this->postJson('/api/orders', [
            'address_name' => 'Ev',
            'address_type' => 'shipping',
            'district_id' => $district->id,
            'address' => 'Test street 1',
        ]);

        $response->assertStatus(422);
        $response->assertJsonValidationErrors('quantity');

        $this->assertDatabaseCount('orders', 0);
        $this->assertDatabaseCount('order_items', 0);

        $this->assertDatabaseHas('products', [
            'id' => $product->id,
            'stock' => 2,
        ]);

        $this->assertDatabaseCount('cart_items', 1);
        $this->assertDatabaseHas('cart_items', [
            'cart_id' => $cart->id,
            'product_id' => $product->id,
            'quantity' => 5,
        ]);
    }
}
