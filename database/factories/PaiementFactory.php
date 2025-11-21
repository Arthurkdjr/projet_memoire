<?php

namespace Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\Paiement>
 */
class PaiementFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'idReservation' => \App\Models\Reservation::factory(),
            'montant' => fake()->numberBetween(5000, 250000),
            'modePaiement' => fake()->randomElement(['carte', 'mobile', 'especes', 'virement']),
            'datePaiement' => fake()->dateTimeBetween('-1 month', 'now'),
        ];
    }
}
