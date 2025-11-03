<?php

namespace Database\Factories;

use App\Models\Shipment;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\Shipment>
 */
class ShipmentFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'to_name' => fake()->name(),
            'to_address1' => fake()->streetAddress(),
            'to_address2' => null,
            'to_city' => fake()->city(),
            'to_state' => fake()->stateAbbr(),
            'to_postal_code' => fake()->postcode(),
            'to_country_code' => 'US',
            'weight_oz' => fake()->randomFloat(2, 1, 160),
            'length_in' => fake()->randomFloat(2, 4, 20),
            'width_in' => fake()->randomFloat(2, 4, 20),
            'height_in' => fake()->randomFloat(2, 2, 20),
            'package_code' => null,
            'ship_date' => now()->addDays(fake()->numberBetween(0, 14)),
            'insurance_value' => fake()->randomFloat(2, 0, 100),
            'raw_rates' => [],
            'status' => Shipment::STATUS_DRAFT,
        ];
    }
}
