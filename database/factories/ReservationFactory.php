<?php

namespace Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\Reservation>
 */
class ReservationFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'idVoyageur' => \App\Models\User::factory(),
            'idTrajet' => \App\Models\Trajet::factory(),
            'dateReservation' => fake()->dateTimeBetween('-1 month', 'now'),
            'nombrePlaces' => fake()->numberBetween(1, 5),
            'statut' => fake()->randomElement(['en_attente', 'confirmee', 'annulee', 'terminee']),
            'code' => fake()->unique()->regexify('[A-Z0-9]{8}'),
        ];
    }
}
