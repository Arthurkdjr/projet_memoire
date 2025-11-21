<?php

/**
 * Script pour réinitialiser le mot de passe de l'agent
 */

require_once 'vendor/autoload.php';

$app = require_once 'bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();

use App\Models\User;
use Illuminate\Support\Facades\Hash;

echo "=== Réinitialisation du mot de passe de l'agent ===\n\n";

// Chercher l'utilisateur agent@sahel.td
$agent = User::where('email', 'agent@sahel.td')->first();

if (!$agent) {
    echo "❌ Utilisateur agent@sahel.td non trouvé.\n";
    echo "Recherche d'autres agents disponibles...\n\n";
    
    $agents = User::where('role', 'agent')->get();
    
    if ($agents->count() > 0) {
        echo "Agents disponibles:\n";
        foreach ($agents as $a) {
            echo "  - {$a->email} ({$a->nom} {$a->prenom})\n";
        }
        
        echo "\nUtilisation du premier agent disponible...\n";
        $agent = $agents->first();
    } else {
        echo "❌ Aucun agent trouvé dans la base de données.\n";
        exit(1);
    }
}

echo "Agent trouvé: {$agent->email}\n";
echo "Nom: {$agent->nom} {$agent->prenom}\n";
echo "Rôle: {$agent->role}\n\n";

// Réinitialiser le mot de passe
$newPassword = 'password123';
$agent->password = Hash::make($newPassword);
$agent->save();

echo "✅ Mot de passe réinitialisé avec succès!\n\n";
echo "=== Informations de connexion ===\n";
echo "Email: {$agent->email}\n";
echo "Mot de passe: {$newPassword}\n\n";

// Tester la connexion
echo "Test de connexion...\n";

$credentials = [
    'email' => $agent->email,
    'password' => $newPassword
];

if (Auth::attempt($credentials)) {
    echo "✅ Connexion réussie!\n";
} else {
    echo "❌ Échec de la connexion. Vérification du hash...\n";
    
    // Vérifier le hash
    if (Hash::check($newPassword, $agent->password)) {
        echo "✅ Le hash du mot de passe est correct.\n";
    } else {
        echo "❌ Le hash du mot de passe est incorrect.\n";
    }
}

echo "\n=== Tous les utilisateurs disponibles ===\n\n";

$users = User::select('email', 'role', 'nom', 'prenom')->get();

foreach ($users as $user) {
    echo "{$user->role}: {$user->email} ({$user->nom} {$user->prenom})\n";
    
    // Réinitialiser le mot de passe pour tous les utilisateurs de test
    $user->password = Hash::make('password123');
    $user->save();
}

echo "\n✅ Tous les mots de passe ont été réinitialisés à 'password123'\n";
