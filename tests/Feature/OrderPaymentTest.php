<?php

namespace Tests\Feature;

use App\Enums\OrderPaymentStatus;
use App\Enums\OrderStatus;
use App\Enums\PaymentStatus;
use App\Models\Order;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class OrderPaymentTest extends TestCase
{
    use RefreshDatabase;

    protected function auth()
    {
        $user = User::factory()->create();
        $this->withHeader('Authorization', 'Bearer '.auth()->login($user));

        return $user;
    }

    protected function createConfirmedOrder()
    {
        return Order::factory()->create([
            'status' => OrderStatus::Confirmed->value,
            'payment_status' => OrderPaymentStatus::UnPaid->value,
        ]);
    }

    public function can_get_payments()
    {
        $this->auth();

        $order = $this->createConfirmedOrder();

        $response = $this->getJson('/api/payments/get');

        $response->assertStatus(200)
            ->assertJsonStructure([
                'data' => [
                    '*' => [
                        'id',
                        'order_id',
                        'payment_id',
                        'payment_method',
                        'status',
                        'status_label',
                        'payed_amount',
                        'payment_details',
                        'created_at',
                        'updated_at',
                    ],
                ],
                'links',
                'meta',
            ]);
    }

    public function cannot_process_payment_for_non_confirmed_order()
    {
        $this->auth();

        $order = Order::factory()->create([
            'status' => OrderStatus::Pending->value,
        ]);

        $response = $this->postJson("/api/payments/{$order->id}/process", [
            'payment_method' => 'paypal',
        ]);

        $response->assertStatus(422)
            ->assertJson([
                'message' => __('Payments allowed only for confirmed orders.'),
            ]);
    }

    public function cannot_process_payment_with_invalid_gateway()
    {
        $this->auth();

        $order = $this->createConfirmedOrder();

        $response = $this->postJson("/api/payments/{$order->id}/process", [
            'payment_method' => 'wrong_gateway',
        ]);

        $response->assertStatus(422)
            ->assertJsonValidationErrors(['payment_method']);
    }

    public function credit_card_payment_fails_due_to_invalid_key()
    {
        $this->auth();

        $order = $this->createConfirmedOrder();

        $response = $this->postJson("/api/payments/{$order->id}/process", [
            'payment_method' => 'credit_card',
        ]);

        $response->assertStatus(422)
            ->assertJson([
                'message' => __('Payment could not be processed: ').__('invalid key'),
            ]);
    }

    public function paypal_payment_success()
    {
        $this->auth();

        $order = $this->createConfirmedOrder();

        $response = $this->postJson("/api/payments/{$order->id}/process", [
            'payment_method' => 'paypal',
        ]);

        $response->assertStatus(200)
            ->assertJsonStructure([
                'id',
                'order_id',
                'payment_id',
                'payment_method',
                'status',
                'status_label',
                'payed_amount',
                'payment_details',
                'created_at',
                'updated_at',
            ]);

        $this->assertDatabaseHas('order_payments', [
            'order_id' => $order->id,
            'payment_method' => 'paypal',
            'status' => PaymentStatus::Successful->value,
        ]);
    }

    public function payment_method_is_required()
    {
        $this->auth();

        $order = $this->createConfirmedOrder();

        $response = $this->postJson("/api/payments/{$order->id}/process", []);

        $response->assertStatus(422)
            ->assertJsonValidationErrors(['payment_method']);
    }

    public function cannot_process_payment_for_already_paid_order()
    {
        $this->auth();

        $order = Order::factory()->create([
            'status' => OrderStatus::Confirmed->value,
            'payment_status' => OrderPaymentStatus::Paid->value,
        ]);

        $response = $this->postJson("/api/payments/{$order->id}/process", [
            'payment_method' => 'paypal',
        ]);

        $response->assertStatus(422)
            ->assertJson([
                'message' => __('This order has already been paid.'),
            ]);
    }
}
