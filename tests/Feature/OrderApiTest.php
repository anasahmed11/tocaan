<?php

namespace Tests\Feature;

use App\Enums\OrderPaymentStatus;
use App\Enums\OrderStatus;
use App\Models\Order;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Str;
use Tests\TestCase;

class OrderApiTest extends TestCase
{
    use RefreshDatabase;

    protected function auth()
    {
        $user = User::factory()->create();
        $this->withHeader('Authorization', 'Bearer '.auth()->login($user));

        return $user;
    }

    protected function validPayload(): array
    {
        return [
            'customer_name' => 'Test User',
            'customer_email' => 'test@example.com',
            'customer_phone' => '0123456789',
            'items' => [
                [
                    'product_name' => 'Product A',
                    'quantity' => 2,
                    'price' => 50,
                ],
            ],
        ];
    }

    /** ---------- INDEX ---------- */
    public function test_can_get_orders()
    {
        $this->auth();
        Order::factory()->count(3)->create();

        $response = $this->getJson('/api/orders/get');

        $response->assertStatus(200)
            ->assertJsonStructure([
                'data',
            ]);
    }

    public function test_filter_orders_by_status()
    {
        $this->auth();

        Order::factory()->create(['status' => OrderStatus::Pending->value]);
        Order::factory()->create(['status' => OrderStatus::Confirmed->value]);

        $response = $this->getJson('/api/orders/get?status=Pending');

        $response->assertStatus(200)
            ->assertJsonFragment(['status' => 'Pending']);
    }

    /** ---------- CREATE ---------- */
    public function test_can_create_order()
    {
        $this->auth();

        $response = $this->postJson('/api/orders/create', $this->validPayload());

        $response->assertStatus(200)
            ->assertJsonStructure([
                'id',
                'customer_name',
                'customer_email',
                'customer_phone',
                'status',
                'status_label',
                'total',
                'payment_status',
                'payment_status_label',
                'items' => [
                    '*' => [
                        'id',
                        'order_id',
                        'product_name',
                        'price',
                        'quantity',
                        'sub_total',
                        'created_at',
                        'updated_at',
                    ],
                ],
                'created_at',
                'updated_at',
            ]);

        $this->assertDatabaseHas('orders', [
            'customer_email' => 'test@example.com',
        ]);
    }

    public function test_create_order_validation_error()
    {
        $this->auth();

        $response = $this->postJson('/api/orders/create', []);

        $response->assertStatus(422)
            ->assertJsonStructure([
                'message',
                'errors' => ['items'],
            ]);
    }

    /** ---------- UPDATE ---------- */
    public function test_can_update_order()
    {
        $this->auth();

        $order = Order::factory()->create();

        $response = $this->postJson("/api/orders/{$order->id}/update", $this->validPayload());

        $response->assertStatus(200)
            ->assertJsonStructure([
                'id',
                'customer_name',
                'customer_email',
                'customer_phone',
                'status',
                'status_label',
                'total',
                'payment_status',
                'payment_status_label',
                'items' => [
                    '*' => [
                        'id',
                        'order_id',
                        'product_name',
                        'price',
                        'quantity',
                        'sub_total',
                        'created_at',
                        'updated_at',
                    ],
                ],
                'created_at',
                'updated_at',
            ]);
    }

    public function test_cannot_update_order_with_payments()
    {
        $this->auth();

        $order = Order::factory()->create();

        // simulate payment attached
        $order->payments()->create([
            'status' => 'Successful',
            'payment_method' => 'credit_card',
            'payment_id' => 'credit_card_'.Str::random(12),
            'payed_amount' => $order->total,

        ]);

        $order->update(['payment_status' => OrderPaymentStatus::Paid->value]);

        $response = $this->postJson("/api/orders/{$order->id}/update", $this->validPayload());

        $response->assertStatus(403)
            ->assertJsonFragment([
                'message' => 'Cannot edit order that has payments',
            ]);
    }

    public function test_update_order_not_found()
    {
        $this->auth();

        $response = $this->postJson('/api/orders/999999/update', $this->validPayload());

        $response->assertStatus(404);
    }

    /** ---------- DELETE ---------- */
    public function test_can_delete_order()
    {
        $this->auth();

        $order = Order::factory()->create();

        $response = $this->deleteJson("/api/orders/{$order->id}/delete");

        $response->assertStatus(200)
            ->assertJsonFragment([
                'message' => 'order deleted successfully',
            ]);

        $this->assertDatabaseMissing('orders', [
            'id' => $order->id,
        ]);
    }

    public function test_cannot_delete_order_with_payments()
    {
        $this->auth();

        $order = Order::factory()->create();

        $order->payments()->create([
            'status' => 'Successful',
            'payment_method' => 'credit_card',
            'payment_id' => 'credit_card_'.Str::random(12),
            'payed_amount' => $order->total,
        ]);

        $order->update(['payment_status' => OrderPaymentStatus::Paid->value]);

        $response = $this->deleteJson("/api/orders/{$order->id}/delete");

        $response->assertStatus(403)
            ->assertJsonFragment([
                'message' => 'Cannot delete order that has payments',
            ]);
    }

    public function test_delete_order_not_found()
    {
        $this->auth();

        $response = $this->deleteJson('/api/orders/999999/delete');

        $response->assertStatus(404);
    }

    /** ---------- AUTH ---------- */
    public function test_unauthenticated_user_cannot_access_orders()
    {
        $response = $this->getJson('/api/orders/get');

        $response->assertStatus(401);
    }
}
