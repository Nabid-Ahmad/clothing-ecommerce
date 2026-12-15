<?php

namespace Database\Factories;

use App\Enums\Gender;
use App\Models\CustomerProfile;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<CustomerProfile>
 */
class CustomerProfileFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'user_id' => User::factory()->customer(),
            'date_of_birth' => fake()->optional()->date('Y-m-d', '-18 years'),
            'gender' => fake()->optional()->randomElement(Gender::cases()),
            'marketing_opt_in' => fake()->boolean(40),
            'total_orders_count' => 0,
            'total_spent' => 0.00,
            'notes' => null,
        ];
    }
}
