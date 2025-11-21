<?php

/**
 * Script pour récupérer les informations de connexion des utilisateurs de test
 */

require_once 'vendor/autoload.php';

$app = require_once 'bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();

use App\Models\User;
use App\Models\Agent;

echo "=== Informations de Connexion des Utilisateurs de Test ===\n\n";

// 1. Agent
echo "1. AGENT\n";
echo "   Email: agent@sahel.td\n";

$agent = User::where('email', 'agent@sahel.td')->first();
if ($agent) {
    echo "   Rôle: {$agent->role}\n";
    echo "   Nom: {$agent->nom} {$agent->prenom}\n";
    
    // Vérifier si l'agent a une entrée dans la table agents
    $agentRecord = Agent::where('email', 'agent@sahel.td')->first();
    if ($agentRecord) {
        echo "   Compagnie ID: {$agentRecord->idCompagnie}\n";
    }
    
    // Note: Les mots de passe sont hashés, on ne peut pas les récupérer
    echo "   ⚠️  Mot de passe: Le mot de passe est hashé dans la base de données\n";
    echo "   💡 Suggestion: Utilisez 'password' ou 'password123' (mots de passe courants pour les tests)\n";
} else {
    echo "   ❌ Utilisateur non trouvé\n";
}

echo "\n";

// 2. Admin
echo "2. ADMIN\n";
echo "   Email: test@example.com\n";

$admin = User::where('email', 'test@example.com')->first();
if ($admin) {
    echo "   Rôle: {$admin->role}\n";
    echo "   Nom: {$admin->nom} {$admin->prenom}\n";
    echo "   ⚠️  Mot de passe: Le mot de passe est hashé dans la base de données\n";
    echo "   💡 Suggestion: Utilisez 'password' ou 'password123' (mots de passe courants pour les tests)\n";
} else {
    echo "   ❌ Utilisateur non trouvé\n";
}

echo "\n";

// 3. Voyageur
echo "3. VOYAGEUR\n";
echo "   Email: voyageur@transport.td\n";

$voyageur = User::where('email', 'voyageur@transport.td')->first();
if ($voyageur) {
    echo "   Rôle: {$voyageur->role}\n";
    echo "   Nom: {$voyageur->nom} {$voyageur->prenom}\n";
    echo "   ⚠️  Mot de passe: Le mot de passe est hashé dans la base de données\n";
    echo "   💡 Suggestion: Utilisez 'password' ou 'password123' (mots de passe courants pour les tests)\n";
} else {
    echo "   ❌ Utilisateur non trouvé\n";
}

echo "\n";
echo "=== Autres Utilisateurs Disponibles ===\n\n";

// Lister tous les utilisateurs avec leurs rôles
$users = User::select('email', 'role', 'nom', 'prenom')->get();

echo "Total d'utilisateurs: " . $users->count() . "\n\n";

$usersByRole = $users->groupBy('role');

foreach ($usersByRole as $role => $roleUsers) {
    echo strtoupper($role) . "S (" . $roleUsers->count() . "):\n";
    foreach ($roleUsers as $user) {
        echo "  - {$user->email} ({$user->nom} {$user->prenom})\n";
    }
    echo "\n";
}

echo "=== Note Importante ===\n";
echo "Les mots de passe sont hashés avec bcrypt pour la sécurité.\n";
echo "Pour les environnements de test, les mots de passe courants sont généralement:\n";
echo "  - 'password'\n";
echo "  - 'password123'\n";
echo "  - 'secret'\n";
echo "\nSi vous avez besoin de réinitialiser un mot de passe, utilisez:\n";
echo "  php artisan tinker\n";
echo "  \$user = User::where('email', 'EMAIL')->first();\n";
echo "  \$user->password = bcrypt('NOUVEAU_MOT_DE_PASSE');\n";
echo "  \$user->save();\n";
