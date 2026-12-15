<?php

namespace Database\Factories;

use App\Models\CustomerAddress;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<CustomerAddress>
 */
class CustomerAddressFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'user_id' => User::factory()->customer(),
            'label' => fake()->randomElement(['Home', 'Office']),
            'recipient_name' => fake()->name(),
            'phone' => '01'.fake()->randomElement(['3', '5', '6', '7', '8', '9']).fake()->numerify('########'),
            'division' => 'Dhaka',
            'district' => 'Dhaka',
            'upazila_thana' => fake()->randomElement(['Dhanmondi', 'Gulshan', 'Banani', 'Uttara', 'Mirpur']),
            'postal_code' => fake()->numerify('12##'),
            'address_line' => fake()->streetAddress(),
            'is_default_shipping' => false,
            'is_default_billing' => false,
        ];
    }
}
