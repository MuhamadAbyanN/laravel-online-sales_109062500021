<?php

namespace Tests\Feature\Api;

use App\Models\Category;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Product;
use App\Models\ShippingService;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class CancelOrderApiTest extends TestCase
{
    use RefreshDatabase;

    private function createOrderForCustomer(User $customer, string $status = 'pending'): array
    {
        $category = Category::forceCreate([
            'name' => 'Elektronik',
            'slug' => 'elektronik-' . uniqid(),
        ]);

        $product = Product::forceCreate([
            'category_id' => $category->id,
            'sku' => 'SKU-' . strtoupper(uniqid()),
            'name' => 'Keyboard Mechanical',
            'slug' => 'keyboard-mechanical-' . uniqid(),
            'description' => 'Produk uji pembatalan pesanan.',
            'price' => 250000,
            'stock' => 8,
            'is_active' => true,
        ]);

        $shipping = ShippingService::forceCreate([
            'courier' => 'JNE',
            'service' => 'REG',
            'eta' => '2-3 hari',
            'cost' => 15000,
            'is_active' => true,
        ]);

        $order = Order::forceCreate([
            'user_id' => $customer->id,
            'code' => 'ORD-TEST-' . uniqid(),
            'status' => $status,
            'recipient_name' => $customer->name,
            'phone' => '081234567890',
            'address' => 'Jl. Praktikum No. 1, Purwokerto',
            'shipping_service_id' => $shipping->id,
            'shipping_courier' => $shipping->courier,
            'shipping_service' => $shipping->service,
            'shipping_eta' => $shipping->eta,
            'shipping_cost' => 15000,
            'subtotal' => 500000,
            'grand_total' => 515000,
            'ordered_at' => now(),
        ]);

        OrderItem::forceCreate([
            'order_id' => $order->id,
            'product_id' => $product->id,
            'product_name' => $product->name,
            'price' => 250000,
            'quantity' => 2,
            'subtotal' => 500000,
        ]);

        return [$order, $product];
    }

    public function test_customer_can_cancel_own_pending_order_and_restore_stock(): void
    {
        $customer = User::factory()->create(['role' => 'customer']);
        [$order, $product] = $this->createOrderForCustomer($customer, 'pending');

        Sanctum::actingAs($customer);

        $response = $this->patchJson("/api/v1/orders/{$order->id}/cancel");

        $response->assertStatus(200)
            ->assertJsonPath('data.status', 'cancelled');

        $this->assertDatabaseHas('orders', [
            'id' => $order->id,
            'status' => 'cancelled',
        ]);

        $this->assertDatabaseHas('products', [
            'id' => $product->id,
            'stock' => 10,
        ]);
    }

    public function test_customer_cannot_cancel_already_confirmed_order(): void
    {
        $customer = User::factory()->create(['role' => 'customer']);
        [$order, $product] = $this->createOrderForCustomer($customer, 'confirmed');

        Sanctum::actingAs($customer);

        $response = $this->patchJson("/api/v1/orders/{$order->id}/cancel");

        $response->assertStatus(422)
            ->assertJsonFragment([
                'message' => 'Pesanan hanya dapat dibatalkan saat berstatus pending.',
            ]);

        $this->assertDatabaseHas('products', [
            'id' => $product->id,
            'stock' => 8,
        ]);
    }

    public function test_customer_cannot_cancel_another_users_order(): void
    {
        $owner = User::factory()->create(['role' => 'customer']);
        $otherCustomer = User::factory()->create(['role' => 'customer']);
        [$order] = $this->createOrderForCustomer($owner, 'pending');

        Sanctum::actingAs($otherCustomer);

        $response = $this->patchJson("/api/v1/orders/{$order->id}/cancel");

        $response->assertStatus(403);
    }
}