<?php

namespace App\Http\Controllers\API;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Services\UserService;
use App\Http\Requests\UserRequest;

class UserController extends Controller
{
    protected UserService $userService;

    public function __construct(UserService $userService)
    {
        $this->userService = $userService;
    }

    // Liste des utilisateurs (tous les rôles)
    public function index()
    {
        $users = $this->userService->getAllUsers();
        return response()->json($users, 200);
    }

    public function getAdmins(){
        $users = $this->userService->getAdmins();
        return response()->json($users, 200);
    }

    public function getChauffeurs(Request $request){
        $user = $request->user();
        $chauffeurs = $this->userService->getChauffeurs();
        $compagnieId = null;
        
        // Si l'utilisateur est un agent, filtrer les chauffeurs par compagnie
        if ($user && $user->role === 'agent') {
            $agent = \App\Services\AgentHelperService::getAgentFromUser($user);
            
            // Si l'agent est trouvé et a une compagnie, filtrer les chauffeurs
            if ($agent && $agent->idCompagnie) {
                $compagnieId = $agent->idCompagnie;
                
                // Filtrer les chauffeurs qui ont des bus de la compagnie de l'agent
                $chauffeurs = $chauffeurs->filter(function($chauffeur) use ($compagnieId) {
                    $bus = $chauffeur->bus;
                    return $bus && $bus->idCompagnie == $compagnieId;
                });
            }
        }
        
        // Enrichir avec les informations du bus associé
        $chauffeursEnrichis = $chauffeurs->map(function($chauffeur) {
            $bus = $chauffeur->bus;
            return [
                'id' => $chauffeur->id,
                'nom' => $chauffeur->nom,
                'prenom' => $chauffeur->prenom,
                'nom_complet' => $chauffeur->nom_complet,
                'email' => $chauffeur->email,
                'telephone' => $chauffeur->telephone,
                'role' => $chauffeur->role,
                'adresse' => $chauffeur->adresse,
                'date_naissance' => $chauffeur->date_naissance,
                'genre' => $chauffeur->genre,
                'photo_profil' => $chauffeur->photo_profil,
                'bus' => $bus ? [
                    'idBus' => $bus->idBus,
                    'immatriculation' => $bus->immatriculation,
                    'capacite' => $bus->capacite,
                    'statut' => $bus->statut,
                    'type_bus' => $bus->type_bus,
                    'marque' => $bus->marque,
                    'modele' => $bus->modele,
                    'idCompagnie' => $bus->idCompagnie,
                ] : null,
                'a_bus' => $bus !== null,
            ];
        })->values(); // Réindexer le tableau après le filtrage
        
        $response = [
            'success' => true,
            'data' => $chauffeursEnrichis,
            'total' => $chauffeursEnrichis->count(),
        ];
        
        // Ajouter un message informatif pour les agents
        if ($user && $user->role === 'agent') {
            $agent = \App\Services\AgentHelperService::getAgentFromUser($user);
            if (!$agent) {
                $response['message'] = 'Agent non trouvé. Affichage de tous les chauffeurs.';
            } elseif (!$agent->idCompagnie) {
                $response['message'] = 'Aucune compagnie assignée. Affichage de tous les chauffeurs.';
            } else {
                $response['message'] = 'Chauffeurs de la compagnie ' . $compagnieId;
            }
        }
        
        return response()->json($response, 200);
    }

    // Profil de l'utilisateur connecté
    public function profile(Request $request)
    {
        $user = $request->user();
        return response()->json($user, 200);
    }

    // Mise à jour du profil utilisateur
    public function updateProfile(Request $request)
    {
        $user = $request->user();
        
        $validated = $request->validate([
            'nom' => 'sometimes|string|max:255',
            'prenom' => 'sometimes|string|max:255',
            'telephone' => 'sometimes|string|max:20',
            'adresse' => 'sometimes|string',
            'date_naissance' => 'sometimes|date',
            'genre' => 'sometimes|in:M,F',
            'photo_profil' => 'sometimes|string',
        ]);

        $user->update($validated);
        
        return response()->json($user, 200);
    }

    // Création d'un utilisateur
    public function store(UserRequest $request)
    {
        $data = $request->validated();

        // Si nom_complet est fourni, le diviser en nom et prenom
        if (isset($data['nom_complet']) && !isset($data['nom']) && !isset($data['prenom'])) {
            $parts = explode(' ', $data['nom_complet'], 2);
            $data['nom'] = $parts[0] ?? '';
            $data['prenom'] = $parts[1] ?? '';
        }

        // Si type_utilisateur est fourni, l'utiliser comme role
        if (isset($data['type_utilisateur']) && !isset($data['role'])) {
            $data['role'] = $data['type_utilisateur'];
        }

        $user = $this->userService->createUser($data);
        return response()->json($user, 201);
    }

    // Afficher un utilisateur par id
    public function show($id)
    {
        $user = $this->userService->getUserById($id);
        if (!$user) {
            return response()->json(['message' => 'Utilisateur non trouvé'], 404);
        }
        return response()->json($user, 200);
    }

    // Mettre à jour un utilisateur
    public function update(UserRequest $request, $id)
    {
        $data = $request->validated();

        // Si nom_complet est fourni, le diviser en nom et prenom
        if (isset($data['nom_complet']) && !isset($data['nom']) && !isset($data['prenom'])) {
            $parts = explode(' ', $data['nom_complet'], 2);
            $data['nom'] = $parts[0] ?? '';
            $data['prenom'] = $parts[1] ?? '';
        }

        // Si type_utilisateur est fourni, l'utiliser comme role
        if (isset($data['type_utilisateur']) && !isset($data['role'])) {
            $data['role'] = $data['type_utilisateur'];
        }

        $user = $this->userService->updateUser($id, $data);
        if (!$user) {
            return response()->json(['message' => 'Utilisateur non trouvé'], 404);
        }
        return response()->json($user, 200);
    }

    // Supprimer un utilisateur
    public function destroy($id)
    {
        $deleted = $this->userService->deleteUser($id);
        if (!$deleted) {
            return response()->json(['message' => 'Utilisateur non trouvé ou déjà supprimé'], 404);
        }
        return response()->json(['message' => 'Utilisateur supprimé avec succès'], 200);
    }
}
