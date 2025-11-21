<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class TestUserSeeder extends Seeder
{
    /**
     * Exécuter le seeder.
     */
    public function run(): void
    {
        // Utilisateur Admin
        User::firstOrCreate(
            ['email' => 'admin@transport.td'],
            [
                'nom' => 'Admin',
                'prenom' => 'Transport',
                'role' => 'admin',
                'password' => Hash::make('password123'),
                'telephone' => '+23512345678',
                'adresse' => 'N\'Djamena, Tchad',
                'genre' => 'M',
                'actif' => true,
            ]
        );

        // Utilisateur Voyageur
        User::firstOrCreate(
            ['email' => 'voyageur@transport.td'],
            [
                'nom' => 'Doe',
                'prenom' => 'John',
                'role' => 'voyageur',
                'password' => Hash::make('password123'),
                'telephone' => '+23587654321',
                'adresse' => 'Quartier Central, N\'Djamena',
                'genre' => 'M',
                'actif' => true,
            ]
        );

        // Utilisateur Chauffeur
        User::firstOrCreate(
            ['email' => 'chauffeur@transport.td'],
            [
                'nom' => 'Kodjo',
                'prenom' => 'Pierre',
                'role' => 'chauffeur',
                'password' => Hash::make('password123'),
                'telephone' => '+23511223344',
                'adresse' => 'Zone Industrielle, N\'Djamena',
                'genre' => 'M',
                'actif' => true,
            ]
        );

        // Utilisateur Agent
        User::firstOrCreate(
            ['email' => 'agent@transport.td'],
            [
                'nom' => 'Diallo',
                'prenom' => 'Fatou',
                'role' => 'agent',
                'password' => Hash::make('password123'),
                'telephone' => '+23555667788',
                'adresse' => 'Aéroport Hassan Djamous, N\'Djamena',
                'genre' => 'F',
                'actif' => true,
            ]
        );

        echo "Utilisateurs de test créés avec succès !\n";
        echo "Admin: admin@transport.td / password123\n";
        echo "Voyageur: voyageur@transport.td / password123\n";
        echo "Chauffeur: chauffeur@transport.td / password123\n";
        echo "Agent: agent@transport.td / password123\n";
    }
}
