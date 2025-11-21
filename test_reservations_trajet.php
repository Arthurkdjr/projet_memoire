<?php

/**
 * Script de test pour vérifier l'endpoint /api/reservations avec trajet_id
 * 
 * Ce script teste:
 * 1. La récupération des réservations par trajet_id
 * 2. Les autorisations (agent, admin, voyageur)
 * 3. La compatibilité descendante (sans trajet_id)
 */

require_once 'vendor/autoload.php';

$app = require_once 'bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();

use App\Models\User;
use App\Models\Agent;
use App\Models\Compagnie;
use App\Models\Trajet;
use App\Models\Bus;
use App\Models\Reservation;
use Illuminate\Support\Facades\DB;

echo "=== Test de l'endpoint /api/reservations avec trajet_id ===\n\n";

// Configuration de l'API
$baseUrl = 'http://127.0.0.1:8000/api';

/**
 * Fonction pour faire une requête GET avec authentification
 */
function makeGetRequest($url, $token) {
    $ch = curl_init($url);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_HTTPHEADER, [
        'Accept: application/json',
        'Authorization: Bearer ' . $token
    ]);
    
    $response = curl_exec($ch);
    $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);
    
    return [
        'status' => $httpCode,
        'body' => json_decode($response, true)
    ];
}

/**
 * Fonction pour se connecter et obtenir un token
 */
function login($email, $password) {
    global $baseUrl;
    
    $ch = curl_init($baseUrl . '/login');
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_POST, true);
    curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode([
        'email' => $email,
        'password' => $password
    ]));
    curl_setopt($ch, CURLOPT_HTTPHEADER, [
        'Content-Type: application/json',
        'Accept: application/json'
    ]);
    
    $response = curl_exec($ch);
    $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);
    
    $data = json_decode($response, true);
    
    if ($httpCode === 200 && isset($data['token'])) {
        return $data['token'];
    }
    
    return null;
}

// 1. Récupérer un trajet existant avec des réservations
echo "1. Recherche d'un trajet avec des réservations...\n";
$trajet = Trajet::whereHas('reservations')->with('compagnie')->first();

if (!$trajet) {
    echo "❌ Aucun trajet avec réservations trouvé. Création de données de test...\n";
    
    // Créer une compagnie
    $compagnie = Compagnie::first();
    if (!$compagnie) {
        $compagnie = Compagnie::create([
            'nom' => 'Compagnie Test',
            'adresse' => 'Test Address',
            'telephone' => '1234567890',
            'email' => 'test@compagnie.com'
        ]);
    }
    
    // Créer un bus
    $bus = Bus::create([
        'immatriculation' => 'TEST-' . rand(1000, 9999),
        'modele' => 'Test Model',
        'capacite' => 50,
        'idCompagnie' => $compagnie->idCompagnie
    ]);
    
    // Créer un trajet
    $trajet = Trajet::create([
        'lieuDepart' => 'N\'Djamena',
        'lieuArrivee' => 'Moundou',
        'dateDepart' => now()->addDays(1),
        'dateArrivee' => now()->addDays(1)->addHours(6),
        'prix' => 15000,
        'idBus' => $bus->idBus,
        'idCompagnie' => $compagnie->idCompagnie,
        'statut' => 'planifie'
    ]);
    
    // Créer des voyageurs et des réservations
    for ($i = 0; $i < 3; $i++) {
        $voyageur = User::create([
            'nom' => 'Voyageur' . $i,
            'prenom' => 'Test',
            'email' => 'voyageur' . $i . '@test.com',
            'password' => bcrypt('password'),
            'role' => 'voyageur',
            'telephone' => '123456789' . $i
        ]);
        
        Reservation::create([
            'idVoyageur' => $voyageur->id,
            'idTrajet' => $trajet->idTrajet,
            'dateReservation' => now(),
            'nombrePlaces' => rand(1, 3),
            'statut' => 'confirmee',
            'code' => strtoupper(\Illuminate\Support\Str::random(8))
        ]);
    }
    
    echo "✅ Données de test créées\n";
}

$trajetId = $trajet->idTrajet;
$compagnieId = $trajet->idCompagnie;
$reservationsCount = Reservation::where('idTrajet', $trajetId)->count();

echo "✅ Trajet trouvé: ID={$trajetId}, Compagnie={$compagnieId}\n";
echo "   Nombre de réservations: {$reservationsCount}\n\n";

// 2. Tester avec un agent de la même compagnie
echo "2. Test avec un agent de la compagnie {$compagnieId}...\n";

$agent = Agent::where('idCompagnie', $compagnieId)->first();
if (!$agent) {
    echo "   Création d'un agent pour la compagnie...\n";
    $agentUser = User::create([
        'nom' => 'Agent',
        'prenom' => 'Test',
        'email' => 'agent.test@compagnie.com',
        'password' => bcrypt('password'),
        'role' => 'agent',
        'telephone' => '9876543210'
    ]);
    
    $agent = Agent::create([
        'nom' => 'Agent',
        'prenom' => 'Test',
        'email' => 'agent.test@compagnie.com',
        'telephone' => '9876543210',
        'idUtilisateur' => $agentUser->id,
        'idCompagnie' => $compagnieId
    ]);
} else {
    $agentUser = $agent->utilisateur;
    
    // Si l'agent n'a pas d'utilisateur associé, en créer un
    if (!$agentUser) {
        echo "   L'agent existe mais n'a pas d'utilisateur. Création d'un utilisateur...\n";
        $agentUser = User::create([
            'nom' => $agent->nom,
            'prenom' => $agent->prenom,
            'email' => $agent->email ?: 'agent' . $agent->idAgent . '@compagnie.com',
            'password' => bcrypt('password'),
            'role' => 'agent',
            'telephone' => $agent->telephone
        ]);
        
        $agent->idUtilisateur = $agentUser->id;
        $agent->save();
    }
}

$agentToken = login($agentUser->email, 'password');
if (!$agentToken) {
    echo "❌ Impossible de se connecter en tant qu'agent\n";
} else {
    $url = $baseUrl . '/reservations?trajet_id=' . $trajetId;
    echo "   🌐 GET Request: {$url}\n";
    
    $response = makeGetRequest($url, $agentToken);
    echo "   📡 Response Status: {$response['status']}\n";
    echo "   📄 Response Body: " . json_encode($response['body']) . "\n";
    
    if ($response['status'] === 200 && isset($response['body']['data'])) {
        $count = count($response['body']['data']);
        echo "   ✅ {$count} réservation(s) récupérée(s) pour l'agent\n";
    } else {
        echo "   ❌ Erreur lors de la récupération des réservations\n";
    }
}

echo "\n";

// 3. Tester avec un admin
echo "3. Test avec un administrateur...\n";

$admin = User::where('role', 'admin')->first();
if (!$admin) {
    echo "   Création d'un administrateur...\n";
    $admin = User::create([
        'nom' => 'Admin',
        'prenom' => 'Test',
        'email' => 'admin@test.com',
        'password' => bcrypt('password'),
        'role' => 'admin',
        'telephone' => '1111111111'
    ]);
}

$adminToken = login($admin->email, 'password');
if (!$adminToken) {
    echo "❌ Impossible de se connecter en tant qu'admin\n";
} else {
    $url = $baseUrl . '/reservations?trajet_id=' . $trajetId;
    echo "   🌐 GET Request: {$url}\n";
    
    $response = makeGetRequest($url, $adminToken);
    echo "   📡 Response Status: {$response['status']}\n";
    echo "   📄 Response Body: " . json_encode($response['body']) . "\n";
    
    if ($response['status'] === 200 && isset($response['body']['data'])) {
        $count = count($response['body']['data']);
        echo "   ✅ {$count} réservation(s) récupérée(s) pour l'admin\n";
    } else {
        echo "   ❌ Erreur lors de la récupération des réservations\n";
    }
}

echo "\n";

// 4. Tester avec un voyageur
echo "4. Test avec un voyageur...\n";

$reservation = Reservation::where('idTrajet', $trajetId)->first();
if ($reservation) {
    $voyageur = $reservation->voyageur;
    
    $voyageurToken = login($voyageur->email, 'password');
    if (!$voyageurToken) {
        echo "❌ Impossible de se connecter en tant que voyageur\n";
    } else {
        $url = $baseUrl . '/reservations?trajet_id=' . $trajetId;
        echo "   🌐 GET Request: {$url}\n";
        
        $response = makeGetRequest($url, $voyageurToken);
        echo "   📡 Response Status: {$response['status']}\n";
        echo "   📄 Response Body: " . json_encode($response['body']) . "\n";
        
        if ($response['status'] === 200 && isset($response['body']['data'])) {
            $count = count($response['body']['data']);
            echo "   ✅ {$count} réservation(s) récupérée(s) pour le voyageur (ses propres réservations uniquement)\n";
        } else {
            echo "   ❌ Erreur lors de la récupération des réservations\n";
        }
    }
}

echo "\n";

// 5. Test de compatibilité descendante (sans trajet_id)
echo "5. Test de compatibilité descendante (sans trajet_id)...\n";

if ($voyageurToken) {
    $url = $baseUrl . '/reservations';
    echo "   🌐 GET Request: {$url}\n";
    
    $response = makeGetRequest($url, $voyageurToken);
    echo "   📡 Response Status: {$response['status']}\n";
    
    if ($response['status'] === 200 && isset($response['body']['data'])) {
        $count = count($response['body']['data']);
        echo "   ✅ {$count} réservation(s) récupérée(s) (toutes les réservations du voyageur)\n";
    } else {
        echo "   ❌ Erreur lors de la récupération des réservations\n";
    }
}

echo "\n=== Tests terminés ===\n";
