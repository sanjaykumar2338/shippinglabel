<?php

namespace Database\Factories;

use App\Models\ShipFromAddress;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<ShipFromAddress>
 */
class ShipFromAddressFactory extends Factory
{
    protected $model = ShipFromAddress::class;

    public function definition(): array
    {
        $faker = $this->faker;

        return [
            'user_id' => User::factory(),
            'nickname' => $faker->randomElement(['Main Warehouse', 'Downtown Storefront', 'East Hub']),
            'name' => $faker->name(),
            'company' => $faker->company(),
            'phone' => $faker->phoneNumber(),
            'address_line1' => $faker->streetAddress(),
            'address_line2' => $faker->secondaryAddress(),
            'city' => $faker->city(),
            'state' => $faker->stateAbbr(),
            'postal_code' => $faker->postcode(),
            'country_code' => 'US',
            'is_residential' => $faker->boolean(20),
            'is_default' => false,
        ];
    }

    public function default(): self
    {
        return $this->state(fn () => [
            'is_default' => true,
        ]);
    }
}
