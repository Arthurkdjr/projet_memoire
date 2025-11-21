<?php

namespace Database\Factories;

use App\Models\Bus;
use App\Models\Compagnie;
use Illuminate\Database\Eloquent\Factories\Factory;

class BusFactory extends Factory
{
    protected $model = Bus::class;

    public function definition(): array
    {
        return [
            'immatriculation' => $this->faker->unique()->regexify('[A-Z]{2}[0-9]{3}'),
            'capacite' => $this->faker->numberBetween(20, 60),
        ];
    }
}
