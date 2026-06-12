<?php

namespace Database\Factories;

use App\Enums\OrderStatus;
use App\Enums\OrderType;
use App\Models\Client;
use App\Models\Order;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Order>
 */
class OrderFactory extends Factory
{
    protected $model = Order::class;

    public function definition(): array
    {
        return [
            'client_id' => Client::factory(),
            'title' => 'Заказ '.fake()->unique()->numerify('#####'),
            'type' => fake()->randomElement(OrderType::cases()),
            'amount' => fake()->randomFloat(2, 100, 50000),
            'status' => fake()->randomElement(OrderStatus::cases()),
            'ordered_at' => fake()->dateTimeBetween('-1 year', 'now')->format('Y-m-d'),
        ];
    }
}
