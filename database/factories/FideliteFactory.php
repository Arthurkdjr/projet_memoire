<?php

namespace Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\Fidelite>
 */
class FideliteFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'idUtilisateur' => \App\Models\User::factory(),
            'points_actuels' => $this->faker->numberBetween(0, 1000),
            'points_totaux' => $this->faker->numberBetween(0, 2000),
            'niveau' => $this->faker->randomElement(['bronze', 'argent', 'or', 'platine']),
            'voyages_effectues' => $this->faker->numberBetween(0, 50),
            'montant_total_depense' => $this->faker->randomFloat(2, 0, 10000),
            'date_dernier_voyage' => $this->faker->optional()->date(),
            'actif' => true,
        ];
    }
}
