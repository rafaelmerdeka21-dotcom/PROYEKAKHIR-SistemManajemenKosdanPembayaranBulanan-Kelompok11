<?php

namespace Database\Factories;

use App\Models\Property;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Property>
 */
class PropertyFactory extends Factory
{
    protected $model = Property::class;

    public function definition(): array
    {
        return [
            'user_id' => User::factory(),
            'name' => 'Kos ' . fake()->streetName(),
            'address' => fake()->address(),
            'timezone' => 'Asia/Jakarta',
            'bank_name' => fake()->randomElement(['BCA', 'Mandiri', 'BRI', 'BNI']),
            'bank_account_no' => fake()->numerify('##########'),
            'bank_account_name' => fake()->name(),
            'utilities_mode' => fake()->randomElement(['included', 'separated']),
            'bill_creation_days' => 5,
            'is_active' => true,
        ];
    }
}
