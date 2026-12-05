<?php

namespace Tests\Feature;

use App\Models\Order;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class OrderAuthorizationTest extends TestCase
{
    use RefreshDatabase;

    public function test_user_cannot_view_another_users_order_detail(): void
    {
        $userA = $this->createUser('user-a@example.com', '5550000010');
        $userB = $this->createUser('user-b@example.com', '5550000011');

        $orderA = $this->createOrder($userA, 'ORD-USER-A');

        Sanctum::actingAs($userB);

        $response = $this->getJson("/api/orders/{$orderA->id}");

        $response->assertNotFound();

        $this->assertDatabaseHas('orders', [
            'id' => $orderA->id,
            'user_id' => $userA->id,
            'order_number' => 'ORD-USER-A',
            'status' => 'pending',
            'subtotal' => '100.00',
            'tax_total' => '18.00',
            'total' => '118.00',
        ]);

        $this->assertDatabaseCount('orders', 1);
        $this->assertDatabaseHas('order_items', [
            'order_id' => $orderA->id,
            'product_name' => 'Snapshot Product',
            'quantity' => 1,
        ]);
    }

    public function test_order_index_returns_only_the_authenticated_users_orders(): void
    {
        $userA = $this->createUser('user-a@example.com', '5550000020');
        $userB = $this->createUser('user-b@example.com', '5550000021');

        $orderA = $this->createOrder($userA, 'ORD-USER-A');
        $orderB = $this->createOrder($userB, 'ORD-USER-B');

        Sanctum::actingAs($userB);

        $response = $this->getJson('/api/orders');

        $response->assertOk();

        $orderIds = collect($response->json('data'))->pluck('id');

        $this->assertTrue($orderIds->contains($orderB->id));
        $this->assertFalse($orderIds->contains($orderA->id));
        $this->assertCount(1, $orderIds);

        $response->assertJsonMissing([
            'order_number' => 'ORD-USER-A',
        ]);
        $response->assertJsonFragment([
            'id' => $orderB->id,
            'order_number' => 'ORD-USER-B',
        ]);
    }

    public function test_unauthenticated_requests_to_order_endpoints_are_rejected(): void
    {
        $user = $this->createUser('user-a@example.com', '5550000030');
        $order = $this->createOrder($user, 'ORD-USER-A');

        $this->getJson('/api/orders')->assertUnauthorized();
        $this->getJson("/api/orders/{$order->id}")->assertUnauthorized();
        $this->postJson('/api/orders', [])->assertUnauthorized();

        $this->assertDatabaseCount('orders', 1);
        $this->assertDatabaseHas('orders', [
            'id' => $order->id,
            'user_id' => $user->id,
        ]);
    }

    private function createUser(string $email, string $phone): User
    {
        return User::query()->create([
            'first_name' => 'Test',
            'last_name' => 'User',
            'email' => $email,
            'phone' => $phone,
            'password' => 'password',
        ]);
    }

    private function createOrder(User $user, string $orderNumber): Order
    {
        $order = $user->orders()->create([
            'order_number' => $orderNumber,
            'status' => 'pending',
            'subtotal' => 100,
            'tax_total' => 18,
            'total' => 118,
            'address_name' => 'Ev',
            'address_type' => 'shipping',
            'city_name' => 'Istanbul',
            'district_name' => 'Kadikoy',
            'delivery_address' => 'Test street 1',
        ]);

        $order->items()->create([
            'product_id' => null,
            'product_name' => 'Snapshot Product',
            'quantity' => 1,
            'unit_price' => 100,
            'tax_rate' => 18,
            'subtotal' => 100,
            'tax_total' => 18,
            'total' => 118,
        ]);

        return $order;
    }
}
