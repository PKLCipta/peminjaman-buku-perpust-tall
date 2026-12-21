<?php

namespace Database\Factories;

use App\Models\PurchaseBatch;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<PurchaseBatch>
 */
class PurchaseBatchFactory extends Factory
{
    public function definition(): array
    {
        return [
            'code' => 'PB-'.strtoupper(fake()->unique()->bothify('########')),
            'purchased_at' => fake()->date(),
            'supplier' => fake()->company(),
            'notes' => fake()->optional()->sentence(),
        ];
    }
}
