<?php

namespace Database\Factories;

use App\Enums\OrderPaymentStatus;
use App\Enums\OrderStatus;
use App\Models\Order;
use App\Models\OrderItem;
use Illuminate\Database\Eloquent\Factories\Factory;

class OrderFactory extends Factory
{
    protected $model = Order::class;

    public function definition(): array
    {
        return [
            'customer_name' => $this->faker->name(),
            'customer_email' => $this->faker->unique()->safeEmail(),
            'customer_phone' => $this->faker->phoneNumber(),
            'status' => $this->faker->randomElement(OrderStatus::cases())->value,
            'payment_status' => $this->faker->randomElement(OrderPaymentStatus::cases())->value,
            'total' => 0,
        ];
    }

    public function configure()
    {
        return $this->afterCreating(function (Order $order) {
            // Create between 1-5 items
            $items = OrderItem::factory()->count(rand(1, 5))->make();

            $total = 0;
            foreach ($items as $item) {
                $item->order_id = $order->id;
                $item->sub_total = $item->quantity * $item->price;
                $item->save();

                $total += $item->sub_total;
            }

            // Update order total
            $order->total = $total;
            $order->save();
        });
    }
}
