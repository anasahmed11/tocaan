<?php

namespace Database\Factories;

use App\Models\Order;
use App\Models\OrderItem;
use Illuminate\Database\Eloquent\Factories\Factory;

class OrderItemFactory extends Factory
{
    protected $model = OrderItem::class;

    public function definition(): array
    {
        $quantity = $this->faker->numberBetween(1, 5);
        $price = $this->faker->randomFloat(2, 10, 200);

        return [
            //            'order_id' => Order::factory(),
            'product_name' => $this->faker->word(),
            'quantity' => $quantity,
            'price' => $price,
            'sub_total' => $quantity * $price,
        ];
    }
}
