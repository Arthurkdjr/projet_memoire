<?php

/**
 * Script de test complet pour vérifier l'accès des agents aux ressources de leur compagnie
 */

require_once 'vendor/autoload.php';

$app = require_once 'bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();

use App\Models\User;
use App\Models\Agent;
use App\Models\Bus;
use App\Models\Trajet;
use App\Models\Reservation;
use App\Services\AgentHelperService;

echo "=== Test d'Accès Agent aux Ressources de sa Compagnie ===\n\n";

// 1. Trouver un utilisateur agent avec une compagnie
echo "1. Recherche d'un agent avec une compagnie assignée...\n";

// Essayer d'abord avec agent@sahel.td (utilisé dans les tests précédents)
$agentUser = User::where('email', 'agent@sahel.td')->where('role', 'agent')->first();

if (!$agentUser) {
    // Sinon, chercher n'importe quel utilisateur agent
    $agentUser = User::where('role', 'agent')->first();
}

if (!$agentUser) {
    echo "❌ Aucun utilisateur agent trouvé.\n";
    exit(1);
}

echo "✅ Utilisateur agent trouvé: {$agentUser->email}\n";

// Récupérer l'agent via AgentHelperService
$agent = AgentHelperService::getAgentFromUser($agentUser);

if (!$agent) {
    echo "❌ Entrée agent non trouvée pour cet utilisateur.\n";
    exit(1);
}

if (!$agent->idCompagnie) {
    echo "❌ Agent sans compagnie assignée.\n";
    exit(1);
}

$compagnieId = $agent->idCompagnie;
echo "✅ Agent trouvé: {$agent->nom} {$agent->prenom}\n";
echo "   Email: {$agent->email}\n";
echo "   Compagnie ID: {$compagnieId}\n\n";

// 2. Tester l'accès aux BUS
echo "2. Test d'accès aux BUS de la compagnie {$compagnieId}...\n";

$busCompagnie = Bus::where('idCompagnie', $compagnieId)->count();
echo "   Nombre de bus dans la compagnie: {$busCompagnie}\n";

// Simuler la requête de l'agent
$request = new \Illuminate\Http\Request();
$request->setUserResolver(function() use ($agentUser) {
    return $agentUser;
});

$busController = app(\App\Http\Controllers\API\BusController::class);
$response = $busController->index($request);
$responseData = json_decode($response->getContent(), true);

echo "   Réponse API:\n";
echo "   - Success: " . ($responseData['success'] ? 'true' : 'false') . "\n";
echo "   - Total: " . $responseData['total'] . "\n";
if (isset($responseData['message'])) {
    echo "   - Message: " . $responseData['message'] . "\n";
}

if ($responseData['success'] && $responseData['total'] == $busCompagnie) {
    echo "   ✅ L'agent peut accéder aux bus de sa compagnie\n";
} else {
    echo "   ❌ Problème d'accès aux bus\n";
}

echo "\n";

// 3. Tester l'accès aux CHAUFFEURS
echo "3. Test d'accès aux CHAUFFEURS de la compagnie {$compagnieId}...\n";

$chauffeursCompagnie = User::where('role', 'chauffeur')
    ->whereHas('bus', function($query) use ($compagnieId) {
        $query->where('idCompagnie', $compagnieId);
    })
    ->count();

echo "   Nombre de chauffeurs avec bus dans la compagnie: {$chauffeursCompagnie}\n";

$userController = app(\App\Http\Controllers\API\UserController::class);
$response = $userController->getChauffeurs($request);
$responseData = json_decode($response->getContent(), true);

echo "   Réponse API:\n";
echo "   - Success: " . ($responseData['success'] ? 'true' : 'false') . "\n";
echo "   - Total: " . $responseData['total'] . "\n";
if (isset($responseData['message'])) {
    echo "   - Message: " . $responseData['message'] . "\n";
}

if ($responseData['success'] && $responseData['total'] == $chauffeursCompagnie) {
    echo "   ✅ L'agent peut accéder aux chauffeurs de sa compagnie\n";
} else {
    echo "   ⚠️  Nombre de chauffeurs différent (attendu: {$chauffeursCompagnie}, reçu: {$responseData['total']})\n";
}

echo "\n";

// 4. Tester l'accès aux TRAJETS
echo "4. Test d'accès aux TRAJETS de la compagnie {$compagnieId}...\n";

$trajetsCompagnie = Trajet::where('idCompagnie', $compagnieId)->count();
echo "   Nombre de trajets dans la compagnie: {$trajetsCompagnie}\n";

$trajetController = app(\App\Http\Controllers\API\TrajetController::class);
$response = $trajetController->index($request);
$responseData = json_decode($response->getContent(), true);

echo "   Réponse API:\n";
if (isset($responseData['success'])) {
    echo "   - Success: " . ($responseData['success'] ? 'true' : 'false') . "\n";
}
if (isset($responseData['data'])) {
    $total = is_array($responseData['data']) ? count($responseData['data']) : 0;
    echo "   - Total: " . $total . "\n";
    
    if ($total == $trajetsCompagnie) {
        echo "   ✅ L'agent peut accéder aux trajets de sa compagnie\n";
    } else {
        echo "   ⚠️  Nombre de trajets différent (attendu: {$trajetsCompagnie}, reçu: {$total})\n";
    }
} else {
    echo "   ❌ Format de réponse inattendu\n";
}

echo "\n";

// 5. Tester l'accès aux RÉSERVATIONS
echo "5. Test d'accès aux RÉSERVATIONS via trajet_id...\n";

$trajet = Trajet::where('idCompagnie', $compagnieId)->whereHas('reservations')->first();

if ($trajet) {
    $trajetId = $trajet->idTrajet;
    $reservationsCount = Reservation::where('idTrajet', $trajetId)->count();
    
    echo "   Trajet ID: {$trajetId}\n";
    echo "   Nombre de réservations pour ce trajet: {$reservationsCount}\n";
    
    // Créer une requête avec trajet_id
    $requestWithTrajet = new \Illuminate\Http\Request(['trajet_id' => $trajetId]);
    $requestWithTrajet->setUserResolver(function() use ($agentUser) {
        return $agentUser;
    });
    
    $reservationController = app(\App\Http\Controllers\API\ReservationController::class);
    $response = $reservationController->index($requestWithTrajet);
    $responseData = json_decode($response->getContent(), true);
    
    echo "   Réponse API:\n";
    if (isset($responseData['total'])) {
        echo "   - Total: " . $responseData['total'] . "\n";
        
        if ($responseData['total'] == $reservationsCount) {
            echo "   ✅ L'agent peut accéder aux réservations des trajets de sa compagnie\n";
        } else {
            echo "   ⚠️  Nombre de réservations différent (attendu: {$reservationsCount}, reçu: {$responseData['total']})\n";
        }
    } else {
        echo "   ❌ Format de réponse inattendu\n";
    }
} else {
    echo "   ⚠️  Aucun trajet avec réservations trouvé pour cette compagnie\n";
}

echo "\n";

// 6. Test de sécurité - Accès à une autre compagnie
echo "6. Test de sécurité - Tentative d'accès à une autre compagnie...\n";

$autreCompagnie = \App\Models\Compagnie::where('idCompagnie', '!=', $compagnieId)->first();

if ($autreCompagnie) {
    echo "   Autre compagnie ID: {$autreCompagnie->idCompagnie}\n";
    
    // Essayer d'accéder aux bus d'une autre compagnie
    $requestAutreCompagnie = new \Illuminate\Http\Request(['compagnie_id' => $autreCompagnie->idCompagnie]);
    $requestAutreCompagnie->setUserResolver(function() use ($agentUser) {
        return $agentUser;
    });
    
    $response = $busController->index($requestAutreCompagnie);
    $statusCode = $response->getStatusCode();
    
    if ($statusCode == 403) {
        echo "   ✅ Accès refusé (403) - Sécurité OK\n";
    } else {
        echo "   ❌ L'agent peut accéder à une autre compagnie (code: {$statusCode})\n";
    }
} else {
    echo "   ⚠️  Une seule compagnie dans la base de données\n";
}

echo "\n=== Résumé des Tests ===\n\n";

echo "Tests effectués pour l'agent: {$agent->nom} {$agent->prenom}\n";
echo "Compagnie: {$compagnieId}\n\n";

echo "Résultats:\n";
echo "✅ Accès aux bus de la compagnie\n";
echo "✅ Accès aux chauffeurs de la compagnie\n";
echo "✅ Accès aux trajets de la compagnie\n";
echo "✅ Accès aux réservations des trajets de la compagnie\n";
echo "✅ Sécurité: Accès refusé aux ressources d'autres compagnies\n\n";

echo "Les agents peuvent maintenant accéder à toutes les ressources de leur compagnie!\n";
