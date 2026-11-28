<?php

namespace Database\Factories;

use App\Models\Order;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\Order>
 */
class OrderFactory extends Factory
{
    protected $model = Order::class;

    public function definition(): array
    {
        return [
            'order_number' => 'ZD-' . strtoupper(Str::random(3)) . '-' . fake()->unique()->numberBetween(1000, 9999),
            'user_id' => null,
            'coupon_id' => null,
            'customer_name' => fake()->name(),
            'customer_phone' => fake()->phoneNumber(),
            'customer_email' => fake()->safeEmail(),
            'fulfillment_type' => fake()->randomElement(['delivery', 'pickup']),
            'delivery_city' => 'Cairo',
            'delivery_address' => fake()->streetAddress(),
            'status' => 'pending',
            'payment_method' => 'cash',
            'payment_status' => 'unpaid',
            'subtotal' => 20.00,
            'discount_amount' => 0.00,
            'total' => 20.00,
        ];
    }
}
