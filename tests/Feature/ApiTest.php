<?php

use App\Models\User;
use App\Models\Compagnie;
use App\Models\Trajet;
use App\Models\Bus;
use App\Models\Reservation;
use App\Models\Paiement;
use App\Models\Fidelite;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;

uses(RefreshDatabase::class);

test('API retourne une réponse réussie', function () {
    $response = $this->get('/api/test');

    $response->assertStatus(200)
             ->assertJson([
                 'status' => 'success',
                 'message' => 'API Transport Tchad fonctionne correctement'
             ]);
});

test('API test de base de données fonctionne', function () {
    // Créer des données de test
    User::factory()->count(5)->create();
    Compagnie::factory()->count(2)->create();
    Trajet::factory()->count(3)->create();
    Reservation::factory()->count(10)->create();
    Paiement::factory()->count(8)->create();

    $response = $this->get('/api/test/database');

    $response->assertStatus(200)
             ->assertJsonStructure([
                 'status',
                 'message',
                 'data' => [
                     'users_count',
                     'trajets_count',
                     'reservations_count',
                     'paiements_count',
                     'database_name',
                     'connection_status'
                 ]
             ])
             ->assertJson([
                 'status' => 'success',
                 'data.connection_status' => 'connected'
             ]);
});

test('API test du cache fonctionne', function () {
    $response = $this->get('/api/test/cache');

    $response->assertStatus(200)
             ->assertJsonStructure([
                 'status',
                 'message',
                 'data' => [
                     'cache_driver',
                     'test_write',
                     'cache_store'
                 ]
             ]);
});

test('API test complet du système fonctionne', function () {
    // Créer des données de test
    User::factory()->count(3)->create();
    Trajet::factory()->count(2)->create();
    Reservation::factory()->count(5)->create();
    Paiement::factory()->count(4)->create();

    $response = $this->get('/api/test/full');

    $response->assertStatus(200)
             ->assertJsonStructure([
                 'status',
                 'message',
                 'timestamp',
                 'tests' => [
                     'api',
                     'database',
                     'cache',
                     'statistics'
                 ]
             ]);
});

test('API test de performance fonctionne', function () {
    // Créer des données pour les tests de performance
    User::factory()->count(100)->create();
    Trajet::factory()->count(50)->create();
    Reservation::factory()->count(200)->create();

    $response = $this->get('/api/test/performance');

    $response->assertStatus(200)
             ->assertJsonStructure([
                 'status',
                 'message',
                 'total_time',
                 'tests',
                 'performance_rating'
             ]);
});

test('API nettoyage fonctionne en développement', function () {
    // Simuler l'environnement de développement
    app()->detectEnvironment(function () {
        return 'local';
    });

    $response = $this->post('/api/test/cleanup');

    $response->assertStatus(200)
             ->assertJson([
                 'status' => 'success',
                 'message' => 'Nettoyage terminé'
             ]);
});

test('API nettoyage est refusé en production', function () {
    // Simuler l'environnement de production
    app()->detectEnvironment(function () {
        return 'production';
    });

    $response = $this->post('/api/test/cleanup');

    $response->assertStatus(403)
             ->assertJson([
                 'status' => 'error',
                 'message' => 'Cette action n\'est autorisée qu\'en développement'
             ]);
});

test('API authentification utilisateur fonctionne', function () {
    $user = User::factory()->create();

    // Authentifier l'utilisateur
    Sanctum::actingAs($user);

    $response = $this->get('/api/user/profile');

    $response->assertStatus(200);
});

test('API CRUD utilisateurs fonctionne', function () {
    $user = User::factory()->create();

    // Test de récupération
    $response = $this->get('/api/utilisateurs');
    $response->assertStatus(200);

    // Test de récupération d'un utilisateur spécifique
    $response = $this->get("/api/utilisateurs/{$user->id}");
    $response->assertStatus(200);
});

test('API chauffeurs fonctionne', function () {
    // Créer un utilisateur admin pour accéder à la route
    $admin = User::factory()->create(['role' => 'admin']);
    Sanctum::actingAs($admin);

    // Créer quelques chauffeurs
    User::factory()->count(3)->create(['role' => 'chauffeur']);

    $response = $this->get('/api/chauffeurs');

    $response->assertStatus(200)
             ->assertJsonStructure([
                 '*' => [
                     'id',
                     'nom',
                     'prenom',
                     'email',
                     'role'
                 ]
             ]);
});

test('API CRUD compagnies fonctionne', function () {
    $compagnie = Compagnie::factory()->create();

    // Test de récupération
    $response = $this->get('/api/compagnies');
    $response->assertStatus(200);

    // Test de récupération d'une compagnie spécifique
    $response = $this->get("/api/compagnies/{$compagnie->id}");
    $response->assertStatus(200);
});

test('API CRUD trajets fonctionne', function () {
    $trajet = Trajet::factory()->create();

    // Test de récupération
    $response = $this->get('/api/trajets');
    $response->assertStatus(200);

    // Test de récupération d'un trajet spécifique
    $response = $this->get("/api/trajets/{$trajet->id}");
    $response->assertStatus(200);
});

test('API CRUD bus fonctionne', function () {
    $bus = Bus::factory()->create();

    // Test de récupération
    $response = $this->get('/api/vehicules');
    $response->assertStatus(200);

    // Test de récupération d'un bus spécifique
    $response = $this->get("/api/vehicules/{$bus->id}");
    $response->assertStatus(200);
});

test('API CRUD réservations fonctionne', function () {
    $reservation = Reservation::factory()->create();

    // Test de récupération
    $response = $this->get('/api/reservations');
    $response->assertStatus(200);

    // Test de récupération d'une réservation spécifique
    $response = $this->get("/api/reservations/{$reservation->id}");
    $response->assertStatus(200);
});

test('API CRUD paiements fonctionne', function () {
    $paiement = Paiement::factory()->create();

    // Test de récupération
    $response = $this->get('/api/paiements');
    $response->assertStatus(200);

    // Test de récupération d'un paiement spécifique
    $response = $this->get("/api/paiements/{$paiement->id}");
    $response->assertStatus(200);
});

test('API statistiques fonctionne', function () {
    // Créer des données de test
    User::factory()->count(10)->create();
    Trajet::factory()->count(5)->create();
    Reservation::factory()->count(20)->create();
    Paiement::factory()->count(15)->create();

    // Authentifier un utilisateur pour accéder aux statistiques
    $user = User::factory()->create();
    Sanctum::actingAs($user);

    $response = $this->get('/api/statistiques');

    $response->assertStatus(200)
             ->assertJsonStructure([
                 'status',
                 'data' => [
                     'total_users',
                     'total_trajets',
                     'total_reservations',
                     'total_paiements',
                     'reservations_today',
                     'paiements_today',
                     'revenue_total',
                     'revenue_today'
                 ]
             ]);
});

test('API zones fonctionne', function () {
    $response = $this->get('/api/zones');

    $response->assertStatus(200);
});

test('API tarifs fonctionne', function () {
    $response = $this->get('/api/tarifs');

    $response->assertStatus(200);
});

test('API horaires fonctionne', function () {
    $response = $this->get('/api/horaires');

    $response->assertStatus(200);
});

test('API notifications fonctionne', function () {
    $response = $this->get('/api/notifications');

    $response->assertStatus(200);
});

test('API incidents fonctionne', function () {
    $response = $this->get('/api/incidents');

    $response->assertStatus(200);
});

test('API positions bus fonctionne', function () {
    // Authentifier un utilisateur pour accéder aux positions
    $user = User::factory()->create();
    Sanctum::actingAs($user);

    $response = $this->get('/api/positions');

    $response->assertStatus(200);
});

test('API arrêts fonctionne', function () {
    $response = $this->get('/api/arrets');

    $response->assertStatus(200);
});

test('API bagages fonctionne', function () {
    $response = $this->get('/api/bagages');

    $response->assertStatus(200);
});

test('API points d\'intérêt fonctionne', function () {
    $response = $this->get('/api/points-interet');

    $response->assertStatus(200);
});

test('API fidélité fonctionne', function () {
    // Authentifier un utilisateur pour accéder à la fidélité
    $user = User::factory()->create();
    // Créer un programme de fidélité pour l'utilisateur
    Fidelite::factory()->create(['idUtilisateur' => $user->id]);
    Sanctum::actingAs($user);

    $response = $this->get('/api/fidelite');

    $response->assertStatus(200);
});
