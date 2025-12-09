<?php

namespace Database\Factories;

use App\Enums\PaymentStatus;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\OrderPayment>
 */
class OrderPaymentFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'order_id' => \App\Models\Order::factory(),
            'payment_id' => 'pay_'.$this->faker->uuid(),
            'status' => $this->faker->randomElement(PaymentStatus::cases())->value,
            'payment_method' => $this->faker->randomElement(['credit_card', 'paypal']),
            'payed_amount' => $this->faker->randomFloat(2, 10, 500),
            'payment_details' => [],
        ];
    }
}
