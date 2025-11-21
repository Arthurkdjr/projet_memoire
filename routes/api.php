<?php

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

// Contrôleurs
use App\Http\Controllers\API\AuthController;
use App\Http\Controllers\API\UserController;
use App\Http\Controllers\API\CompagnieController;
use App\Http\Controllers\API\BusController;
use App\Http\Controllers\API\AgentController;
use App\Http\Controllers\API\TrajetController;
use App\Http\Controllers\API\ReservationController;
use App\Http\Controllers\API\PaiementController;
use App\Http\Controllers\API\IncidentController;
use App\Http\Controllers\API\NotificationController;
use App\Http\Controllers\API\PositionBusController;
use App\Http\Controllers\API\ArretController;
use App\Http\Controllers\API\StatistiqueController;
use App\Http\Controllers\API\ZoneController;
use App\Http\Controllers\API\TarifController;
use App\Http\Controllers\API\HoraireController;
use App\Http\Controllers\API\BagageController;
use App\Http\Controllers\API\PointInteretController;
use App\Http\Controllers\API\FideliteController;
use App\Http\Controllers\API\TestController;
use App\Http\Controllers\API\FcmTokenController;

// ========================================
// ROUTES PUBLIQUES (sans authentification)
// ========================================

// Authentification avec rate limiting strict (5 tentatives par minute)
Route::middleware(['throttle:5,1'])->group(function () {
    Route::post('/login', [AuthController::class, 'login']);
    Route::post('/inscription', [AuthController::class, 'register']);
});

// Informations publiques avec rate limiting (60 requêtes par minute)
Route::middleware(['throttle:60,1'])->group(function () {
    Route::get('/zones', [ZoneController::class, 'index']);
    Route::get('/zones/{id}', [ZoneController::class, 'show']);
    Route::get('/zones/type/{type}', [ZoneController::class, 'parType']);
    Route::post('/zones/proches', [ZoneController::class, 'proches']);

    // Compagnies (publiques)
    Route::get('/compagnies', [CompagnieController::class, 'index']);
});

// Liste publique des chauffeurs (informations limitées)
Route::get('/chauffeurs', [UserController::class, 'getChauffeurs']);

// Routes publiques avec rate limiting modéré
Route::middleware(['throttle:60,1'])->group(function () {
    Route::get('/tarifs', [TarifController::class, 'index']);
    Route::get('/tarifs/{id}', [TarifController::class, 'show']);
    Route::post('/tarifs/calculer-prix', [TarifController::class, 'calculerPrix']);
    Route::get('/tarifs/zones/{zoneDepart}/{zoneArrivee}', [TarifController::class, 'parZones']);

    Route::get('/horaires', [HoraireController::class, 'index']);
    Route::get('/horaires/{id}', [HoraireController::class, 'show']);
    Route::get('/horaires/trajet/{idTrajet}', [HoraireController::class, 'parTrajet']);
    Route::get('/horaires/jour/{jour}', [HoraireController::class, 'parJour']);
    Route::post('/horaires/par-date', [HoraireController::class, 'parDate']);

    // Recherche de trajets (publique)
    Route::get('/recherche-trajets', [TrajetController::class, 'search']);
    Route::get('/trajets/disponibles', [TrajetController::class, 'disponibles']);
    Route::get('/trajets', [TrajetController::class, 'index']);
    Route::get('/trajets/{id}', [TrajetController::class, 'show']);

    // Points d'intérêt (public)
    Route::get('/points-interet', [PointInteretController::class, 'index']);
    Route::get('/points-interet/proches', [PointInteretController::class, 'proches']);
    Route::get('/points-interet/{id}', [PointInteretController::class, 'show']);
});

// ========================================
// ROUTES PROTÉGÉES (avec authentification)
// ========================================

Route::middleware(['auth:sanctum'])->group(function () {
    
    // Profil utilisateur
    Route::get('/utilisateur/profile', [UserController::class, 'profile']);
    Route::put('/utilisateur/profile', [UserController::class, 'updateProfile']);
    
    // Voyageurs (tous les utilisateurs authentifiés)
    // Note: GET /trajets est maintenant publique (voir section publique ci-dessus)
    Route::get('/reservations', [ReservationController::class, 'index']);
    Route::post('/reservations', [ReservationController::class, 'store']);
    Route::get('/reservations/mes-reservations', [ReservationController::class, 'mesReservations']);
    Route::put('/reservations/{id}/annuler', [ReservationController::class, 'annuler']);
    
    Route::post('/paiements', [PaiementController::class, 'store']);
    Route::get('/paiements/mes-paiements', [PaiementController::class, 'mesPaiements']);
    
    // Routes de paiement
    Route::post('/paiements/initier-mobile', [PaiementController::class, 'initierPaiementMobile']);
    Route::post('/paiements/verifier/{reference}', [PaiementController::class, 'verifierPaiement']);
    Route::post('/paiements/webhook/airtel-money', [PaiementController::class, 'webhookAirtelMoney']);
    Route::post('/paiements/webhook/moov-money', [PaiementController::class, 'webhookMoovMoney']);
    Route::post('/paiements/webhook/orange-money', [PaiementController::class, 'webhookOrangeMoney']);
    Route::post('/paiements/webhook/flutterwave', [PaiementController::class, 'webhookFlutterwave']);
    Route::get('/paiements/success', [PaiementController::class, 'success']);
    Route::get('/paiements/cancel', [PaiementController::class, 'cancel']);
    
    // Bagages
    Route::get('/bagages/mes-bagages', [BagageController::class, 'mesBagages']);
    Route::post('/bagages', [BagageController::class, 'store']);
    Route::get('/bagages/{id}', [BagageController::class, 'show']);
    Route::put('/bagages/{id}', [BagageController::class, 'update']);
    
    // Notifications utilisateur
    Route::get('/notifications/mes-notifications', [NotificationController::class, 'mesNotifications']);
    Route::put('/notifications/{id}/lire', [NotificationController::class, 'marquerCommeLue']);
    
    // Gestion du token FCM pour les notifications push
    Route::post('/fcm-token', [FcmTokenController::class, 'store']);
    Route::get('/fcm-token', [FcmTokenController::class, 'show']);
    Route::delete('/fcm-token', [FcmTokenController::class, 'destroy']);

    // Statistiques générales (pour tous les utilisateurs authentifiés)
    Route::get('/statistiques', [StatistiqueController::class, 'index']);

    // Positions des bus (pour tous les utilisateurs authentifiés)
    Route::get('/positions', [PositionBusController::class, 'index']);

    // Programme de fidélité de l'utilisateur
    Route::get('/fidelite', [FideliteController::class, 'monProgramme']);
    Route::post('/fidelite/ajouter-points', [FideliteController::class, 'ajouterPoints']);
    Route::post('/fidelite/depenser-points', [FideliteController::class, 'depenserPoints']);

    // ========================================
    // ROUTES ADMIN (rôle admin uniquement)
    // ========================================
    
    Route::middleware(['role:admin'])->group(function () {
        // Gestion des utilisateurs
        Route::get('/utilisateurs', [UserController::class, 'index']);
        Route::get('/utilisateurs/{id}', [UserController::class, 'show']);
        Route::post('/utilisateurs', [UserController::class, 'store']);
        Route::put('/utilisateurs/{id}', [UserController::class, 'update']);
        Route::delete('/utilisateurs/{id}', [UserController::class, 'destroy']);
        
        // Liste des admins (pour admin)
        Route::get('/admins', [UserController::class, 'getAdmins']);
        
        // Gestion des compagnies (admin seulement)
        Route::get('/compagnies/{id}', [CompagnieController::class, 'show']);
        Route::post('/compagnies', [CompagnieController::class, 'store']);
        Route::put('/compagnies/{id}', [CompagnieController::class, 'update']);
        Route::delete('/compagnies/{id}', [CompagnieController::class, 'destroy']);
        
        // Gestion des véhicules (bus)
        Route::get('/vehicules', [BusController::class, 'index']);
        Route::get('/vehicules/{id}', [BusController::class, 'show']);
        Route::post('/vehicules', [BusController::class, 'store']);
        Route::put('/vehicules/{id}', [BusController::class, 'update']);
        Route::delete('/vehicules/{id}', [BusController::class, 'destroy']);
        
        // Gestion des agents
        Route::get('/agents', [AgentController::class, 'index']);
        Route::get('/agents/{id}', [AgentController::class, 'show']);
        Route::post('/agents', [AgentController::class, 'store']);
        Route::put('/agents/{id}', [AgentController::class, 'update']);
        Route::delete('/agents/{id}', [AgentController::class, 'destroy']);
        
        // Gestion des zones et tarifs
        Route::post('/zones', [ZoneController::class, 'store']);
        Route::put('/zones/{id}', [ZoneController::class, 'update']);
        Route::delete('/zones/{id}', [ZoneController::class, 'destroy']);
        
        Route::post('/tarifs', [TarifController::class, 'store']);
        Route::put('/tarifs/{id}', [TarifController::class, 'update']);
        Route::delete('/tarifs/{id}', [TarifController::class, 'destroy']);
        
        Route::post('/horaires', [HoraireController::class, 'store']);
        Route::put('/horaires/{id}', [HoraireController::class, 'update']);
        Route::delete('/horaires/{id}', [HoraireController::class, 'destroy']);
        
        // Statistiques
        Route::get('/statistiques/globales', [StatistiqueController::class, 'globales']);
        Route::get('/statistiques/trajet/{idTrajet}/remplissage', [StatistiqueController::class, 'tauxRemplissageTrajet']);
        Route::get('/statistiques/incidents/type', [StatistiqueController::class, 'incidentsParType']);

        // Gestion des paiements (admin)
        Route::get('/paiements', [PaiementController::class, 'index']);
        Route::get('/paiements/{id}', [PaiementController::class, 'show']);
        Route::put('/paiements/{id}', [PaiementController::class, 'update']);
        Route::delete('/paiements/{id}', [PaiementController::class, 'destroy']);
        Route::post('/paiements/{id}/rembourser', [PaiementController::class, 'rembourserPaiement']);

        // Gestion des points d'intérêt (admin)
        Route::post('/points-interet', [PointInteretController::class, 'store']);
        Route::put('/points-interet/{id}', [PointInteretController::class, 'update']);
        Route::delete('/points-interet/{id}', [PointInteretController::class, 'destroy']);

        // Gestion de la fidélité (admin)
        Route::get('/fidelite-admin', [FideliteController::class, 'index']);
        Route::get('/fidelite-admin/{id}', [FideliteController::class, 'show']);
        Route::post('/fidelite-admin', [FideliteController::class, 'store']);
        Route::put('/fidelite-admin/{id}', [FideliteController::class, 'update']);
        Route::delete('/fidelite-admin/{id}', [FideliteController::class, 'destroy']);
        Route::get('/fidelite-admin/statistiques', [FideliteController::class, 'statistiques']);
    });
    
    // ========================================
    // ROUTES ADMIN + AGENT
    // ========================================
    
    Route::middleware(['role:admin,agent'])->group(function () {
        // Gestion des trajets
        Route::post('/trajets', [TrajetController::class, 'store']);
        Route::put('/trajets/{id}', [TrajetController::class, 'update']);
        Route::delete('/trajets/{id}', [TrajetController::class, 'destroy']);
        
        // Gestion des véhicules (bus) - Admin et Agent
        Route::get('/vehicules', [BusController::class, 'index']);
        Route::get('/vehicules/{id}', [BusController::class, 'show']);
        Route::post('/vehicules', [BusController::class, 'store']);
        Route::put('/vehicules/{id}', [BusController::class, 'update']);
        Route::delete('/vehicules/{id}', [BusController::class, 'destroy']);
        
        // Alias pour les bus (même contrôleur que vehicules)
        Route::get('/bus', [BusController::class, 'index']);
        Route::get('/bus/{id}', [BusController::class, 'show']);
        Route::post('/bus', [BusController::class, 'store']);
        Route::put('/bus/{id}', [BusController::class, 'update']);
        Route::delete('/bus/{id}', [BusController::class, 'destroy']);
        
        // Gestion des arrêts
        Route::get('/arrets', [ArretController::class, 'index']);
        Route::get('/arrets/{id}', [ArretController::class, 'show']);
        Route::post('/arrets', [ArretController::class, 'store']);
        Route::put('/arrets/{id}', [ArretController::class, 'update']);
        Route::delete('/arrets/{id}', [ArretController::class, 'destroy']);
        
        // Gestion des incidents (ordre important : routes spécifiques avant routes avec paramètres)
        Route::get('/incidents', [IncidentController::class, 'index']);
        Route::get('/incidents/ouverts', [IncidentController::class, 'incidentsOuverts']);
        Route::get('/incidents/filtrer', [IncidentController::class, 'filtrer']);
        Route::get('/incidents/{id}', [IncidentController::class, 'show'])->where('id', '[0-9]+');
        Route::post('/incidents', [IncidentController::class, 'store']);
        Route::put('/incidents/{id}', [IncidentController::class, 'update'])->where('id', '[0-9]+');
        Route::delete('/incidents/{id}', [IncidentController::class, 'destroy'])->where('id', '[0-9]+');
        
        // Gestion des réservations (Agent peut valider/annuler)
        Route::put('/reservations/{id}/valider', [ReservationController::class, 'valider']);
        Route::put('/reservations/{id}/annuler', [ReservationController::class, 'annuler']);
        
        // Gestion des paiements (Agent peut valider/annuler)
        Route::put('/paiements/{id}/valider', [PaiementController::class, 'valider']);
        Route::put('/paiements/{id}/annuler', [PaiementController::class, 'annuler']);
        
        // Gestion des notifications
        Route::get('/notifications', [NotificationController::class, 'index']);
        Route::get('/notifications/{id}', [NotificationController::class, 'show']);
        Route::post('/notifications', [NotificationController::class, 'store']);
        Route::put('/notifications/{id}', [NotificationController::class, 'update']);
        Route::delete('/notifications/{id}', [NotificationController::class, 'destroy']);
        
        // Gestion des bagages
        Route::get('/bagages', [BagageController::class, 'index']);
        Route::get('/bagages/reservation/{idReservation}', [BagageController::class, 'parReservation']);
        Route::get('/bagages/statut/{statut}', [BagageController::class, 'parStatut']);
        Route::put('/bagages/{id}/statut', [BagageController::class, 'changerStatut']);
        Route::get('/bagages/reservation/{idReservation}/tarif-total', [BagageController::class, 'calculerTarifTotal']);
    });
    
    // ========================================
    // ROUTES CHAUFFEUR
    // ========================================
    
    Route::middleware(['role:chauffeur'])->group(function () {
        Route::get('/chauffeur/bus', [BusController::class, 'busChauffeur']);
        Route::get('/chauffeur/trajets', [TrajetController::class, 'trajetsChauffeur']);
        Route::get('/chauffeur/notifications', [NotificationController::class, 'notificationsChauffeur']);
        Route::post('/chauffeur/incidents', [IncidentController::class, 'store']);
        Route::put('/chauffeur/trajets/{id}/statut', [TrajetController::class, 'updateStatut']);
        // Routes pour les statistiques chauffeur (ordre important : plus spécifique en premier)
        Route::get('/chauffeur/statistiques', [StatistiqueController::class, 'statistiquesChauffeur']);
        Route::get('/chauffeur/{id}/statistiques', [StatistiqueController::class, 'statistiquesChauffeur']);
        Route::get('/chauffeurs/{id}/statistiques', [StatistiqueController::class, 'statistiquesChauffeur']);
        
        // Position du bus - Endpoint simplifié
        Route::post('/position', [PositionBusController::class, 'storePosition']);
        
        // Position du bus - Endpoints avec bus ID
        Route::post('/bus/{bus}/position', [PositionBusController::class, 'store']);
        Route::get('/bus/{bus}/position', [PositionBusController::class, 'show']);
        Route::get('/bus/{bus}/positions', [PositionBusController::class, 'history']);
    });
});

// ========================================
// ROUTES DE TEST (à supprimer en production)
// ========================================

if (app()->environment('local')) {
    Route::get('/test', [TestController::class, 'index']);
    Route::get('/test/database', [TestController::class, 'testDatabase']);
    Route::get('/test/cache', [TestController::class, 'testCache']);
    Route::get('/test/services', [TestController::class, 'testServices']);
    Route::get('/test/full', [TestController::class, 'fullTest']);
    Route::get('/test/performance', [TestController::class, 'performanceTest']);
    Route::post('/test/cleanup', [TestController::class, 'cleanup']);
}
