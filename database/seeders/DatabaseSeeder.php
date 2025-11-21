<?php

namespace Database\Seeders;

use App\Models\User;
// use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        // User de test idempotent
        User::firstOrCreate(
            ['email' => 'test@example.com'],
            [
                'nom' => 'Test',
                'prenom' => 'User',
                'role' => 'admin',
                'password' => bcrypt('password'),
            ]
        );

        $this->call([
            TestUserSeeder::class,
            ZoneSeeder::class,
            TarifSeeder::class,
            TrajetSeeder::class,
        ]);
    }
}
