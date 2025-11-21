<?php

namespace App\Http\Controllers\API;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Cache;
use App\Models\User;
use App\Models\Trajet;
use App\Models\Reservation;
use App\Models\Paiement;
use App\Services\UserService;
use App\Services\TrajetService;
use App\Services\ReservationService;

class TestController extends Controller
{
    protected $userService;
    protected $trajetService;
    protected $reservationService;

    public function __construct(
        UserService $userService,
        TrajetService $trajetService,
        ReservationService $reservationService
    ) {
        $this->userService = $userService;
        $this->trajetService = $trajetService;
        $this->reservationService = $reservationService;
    }

    /**
     * Test de base de l'API
     */
    public function index()
    {
        return response()->json([
            'status' => 'success',
            'message' => 'API Transport Tchad fonctionne correctement',
            'timestamp' => now()->toISOString(),
            'version' => '1.0.0',
            'environment' => app()->environment()
        ]);
    }

    /**
     * Test de la connexion à la base de données
     */
    public function testDatabase()
    {
        try {
            // Test de connexion
            DB::connection()->getPdo();

            // Statistiques de base
            $stats = [
                'users_count' => User::count(),
                'trajets_count' => Trajet::count(),
                'reservations_count' => Reservation::count(),
                'paiements_count' => Paiement::count(),
                'database_name' => DB::getDatabaseName(),
                'connection_status' => 'connected'
            ];

            return response()->json([
                'status' => 'success',
                'message' => 'Connexion à la base de données réussie',
                'data' => $stats
            ]);

        } catch (\Exception $e) {
            return response()->json([
                'status' => 'error',
                'message' => 'Erreur de connexion à la base de données',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Test du cache
     */
    public function testCache()
    {
        try {
            // Test d'écriture en cache
            Cache::put('test_key', 'test_value', 60);

            // Test de lecture du cache
            $cachedValue = Cache::get('test_key');

            // Test des statistiques de cache (si Redis)
            $cacheStats = [
                'cache_driver' => config('cache.default'),
                'test_write' => $cachedValue === 'test_value',
                'cache_store' => Cache::store()->getStore()
            ];

            return response()->json([
                'status' => 'success',
                'message' => 'Cache fonctionne correctement',
                'data' => $cacheStats
            ]);

        } catch (\Exception $e) {
            return response()->json([
                'status' => 'error',
                'message' => 'Erreur avec le cache',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Test des services
     */
    public function testServices()
    {
        try {
            $results = [];

            // Test UserService
            $users = $this->userService->listerUtilisateurs(1, 5);
            $results['user_service'] = [
                'status' => 'ok',
                'users_count' => count($users['data'] ?? [])
            ];

            // Test TrajetService
            $trajets = $this->trajetService->listerTrajets(1, 5);
            $results['trajet_service'] = [
                'status' => 'ok',
                'trajets_count' => count($trajets['data'] ?? [])
            ];

            // Test ReservationService
            $reservations = $this->reservationService->listerReservations(1, 5);
            $results['reservation_service'] = [
                'status' => 'ok',
                'reservations_count' => count($reservations['data'] ?? [])
            ];

            return response()->json([
                'status' => 'success',
                'message' => 'Tous les services fonctionnent correctement',
                'data' => $results
            ]);

        } catch (\Exception $e) {
            return response()->json([
                'status' => 'error',
                'message' => 'Erreur avec les services',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Test complet du système
     */
    public function fullTest()
    {
        $results = [];

        // Test API de base
        $results['api'] = [
            'status' => 'success',
            'message' => 'API accessible'
        ];

        // Test base de données
        try {
            DB::connection()->getPdo();
            $results['database'] = [
                'status' => 'success',
                'message' => 'Base de données connectée'
            ];
        } catch (\Exception $e) {
            $results['database'] = [
                'status' => 'error',
                'message' => $e->getMessage()
            ];
        }

        // Test cache
        try {
            Cache::put('health_check', 'ok', 5);
            $cached = Cache::get('health_check');
            $results['cache'] = [
                'status' => $cached === 'ok' ? 'success' : 'warning',
                'message' => 'Cache ' . ($cached === 'ok' ? 'fonctionnel' : 'avec problèmes')
            ];
        } catch (\Exception $e) {
            $results['cache'] = [
                'status' => 'error',
                'message' => $e->getMessage()
            ];
        }

        // Statistiques globales
        try {
            $stats = [
                'total_users' => User::count(),
                'total_trajets' => Trajet::count(),
                'total_reservations' => Reservation::count(),
                'total_paiements' => Paiement::count(),
                'reservations_today' => Reservation::whereDate('created_at', today())->count(),
                'paiements_today' => Paiement::whereDate('created_at', today())->count()
            ];
            $results['statistics'] = [
                'status' => 'success',
                'data' => $stats
            ];
        } catch (\Exception $e) {
            $results['statistics'] = [
                'status' => 'error',
                'message' => $e->getMessage()
            ];
        }

        // Déterminer le statut global
        $hasErrors = collect($results)->contains(function ($test) {
            return ($test['status'] ?? 'error') === 'error';
        });

        $globalStatus = $hasErrors ? 'error' : 'success';

        return response()->json([
            'status' => $globalStatus,
            'message' => $globalStatus === 'success'
                ? 'Système entièrement fonctionnel'
                : 'Des erreurs ont été détectées',
            'timestamp' => now()->toISOString(),
            'tests' => $results
        ], $globalStatus === 'error' ? 500 : 200);
    }

    /**
     * Test de performance
     */
    public function performanceTest()
    {
        $startTime = microtime(true);

        // Test de requêtes multiples
        $tests = [];

        // Test 1: Comptage rapide
        $testStart = microtime(true);
        $userCount = User::count();
        $tests['user_count'] = microtime(true) - $testStart;

        // Test 2: Requête avec jointure
        $testStart = microtime(true);
        $reservationsWithUsers = Reservation::with('utilisateur')->take(10)->get();
        $tests['reservations_with_users'] = microtime(true) - $testStart;

        // Test 3: Recherche complexe
        $testStart = microtime(true);
        $trajetsDisponibles = Trajet::where('statut', 'actif')
            ->where('date_depart', '>=', now())
            ->with('compagnie')
            ->take(5)
            ->get();
        $tests['complex_search'] = microtime(true) - $testStart;

        $totalTime = microtime(true) - $startTime;

        return response()->json([
            'status' => 'success',
            'message' => 'Test de performance terminé',
            'total_time' => round($totalTime, 4) . ' secondes',
            'tests' => array_map(function ($time) {
                return round($time, 4) . ' secondes';
            }, $tests),
            'performance_rating' => $totalTime < 1.0 ? 'excellent' :
                                   ($totalTime < 2.0 ? 'bon' : 'à améliorer')
        ]);
    }

    /**
     * Nettoyer les données de test
     */
    public function cleanup(Request $request)
    {
        // Vérifier que nous sommes en environnement de développement
        if (!app()->environment(['local', 'testing'])) {
            return response()->json([
                'status' => 'error',
                'message' => 'Cette action n\'est autorisée qu\'en développement'
            ], 403);
        }

        try {
            // Nettoyer le cache de test
            Cache::forget('test_key');
            Cache::forget('health_check');

            // Optionnellement nettoyer des données de test
            if ($request->has('clear_test_data') && $request->boolean('clear_test_data')) {
                // Attention: ne pas supprimer en production !
                // Ici on pourrait ajouter des nettoyages spécifiques
            }

            return response()->json([
                'status' => 'success',
                'message' => 'Nettoyage terminé'
            ]);

        } catch (\Exception $e) {
            return response()->json([
                'status' => 'error',
                'message' => 'Erreur lors du nettoyage: ' . $e->getMessage()
            ], 500);
        }
    }
}
