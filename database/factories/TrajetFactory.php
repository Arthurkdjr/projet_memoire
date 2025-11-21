<?php

namespace Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\Trajet>
 */
class TrajetFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'villeDepart' => fake()->city(),
            'villeArrivee' => fake()->city(),
            'dateDepart' => fake()->dateTimeBetween('now', '+1 month'),
            'heureDepart' => fake()->time(),
            'idAgent' => \App\Models\Agent::factory(),
            'idCompagnie' => \App\Models\Compagnie::factory(),
            'prix' => fake()->numberBetween(5000, 50000),
            'statut' => fake()->randomElement(['actif', 'annule', 'termine', 'en_cours']),
            'type_trajet' => fake()->randomElement(['urbain', 'interurbain']),
            'duree_estimee' => fake()->numberBetween(30, 480),
            'distance_km' => fake()->numberBetween(10, 1000),
        ];
    }
}
