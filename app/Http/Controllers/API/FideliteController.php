<?php

namespace App\Http\Controllers\API;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\Fidelite;
use App\Models\User;
use Illuminate\Http\JsonResponse;

class FideliteController extends Controller
{
    // Liste de tous les programmes de fidélité
    public function index(Request $request): JsonResponse
    {
        $query = Fidelite::with('utilisateur');

        // Filtrage par niveau
        if ($request->has('niveau')) {
            $query->where('niveau', $request->niveau);
        }

        // Filtrage par statut actif
        if ($request->has('actif')) {
            $query->where('actif', $request->boolean('actif'));
        }

        $fidelites = $query->orderBy('points_totaux', 'desc')->get();

        return response()->json($fidelites);
    }

    // Afficher le programme de fidélité d'un utilisateur
    public function show($id): JsonResponse
    {
        $fidelite = Fidelite::with('utilisateur')->findOrFail($id);

        return response()->json($fidelite);
    }

    // Créer un programme de fidélité pour un utilisateur
    public function store(Request $request): JsonResponse
    {
        $request->validate([
            'idUtilisateur' => 'required|exists:users,id',
            'points_actuels' => 'nullable|integer|min:0',
            'points_totaux' => 'nullable|integer|min:0',
            'niveau' => 'nullable|string|in:bronze,argent,or,platine',
            'voyages_effectues' => 'nullable|integer|min:0',
            'montant_total_depense' => 'nullable|numeric|min:0',
            'actif' => 'nullable|boolean',
        ]);

        // Vérifier si l'utilisateur a déjà un programme de fidélité
        $existing = Fidelite::where('idUtilisateur', $request->idUtilisateur)->first();
        if ($existing) {
            return response()->json([
                'message' => 'Cet utilisateur a déjà un programme de fidélité'
            ], 400);
        }

        $fidelite = Fidelite::create(array_merge($request->all(), [
            'points_actuels' => $request->points_actuels ?? 0,
            'points_totaux' => $request->points_totaux ?? 0,
            'niveau' => $request->niveau ?? 'bronze',
            'voyages_effectues' => $request->voyages_effectues ?? 0,
            'montant_total_depense' => $request->montant_total_depense ?? 0,
            'actif' => $request->actif ?? true,
        ]));

        return response()->json($fidelite, 201);
    }

    // Mettre à jour un programme de fidélité
    public function update(Request $request, $id): JsonResponse
    {
        $fidelite = Fidelite::findOrFail($id);

        $request->validate([
            'points_actuels' => 'sometimes|integer|min:0',
            'points_totaux' => 'sometimes|integer|min:0',
            'niveau' => 'sometimes|string|in:bronze,argent,or,platine',
            'voyages_effectues' => 'sometimes|integer|min:0',
            'montant_total_depense' => 'sometimes|numeric|min:0',
            'actif' => 'sometimes|boolean',
        ]);

        $fidelite->update($request->all());

        // Vérifier si le niveau doit être mis à jour
        $fidelite->verifierNiveau();

        return response()->json($fidelite);
    }

    // Supprimer un programme de fidélité
    public function destroy($id): JsonResponse
    {
        $fidelite = Fidelite::findOrFail($id);
        $fidelite->delete();

        return response()->json(['message' => 'Programme de fidélité supprimé avec succès']);
    }

    // Ajouter des points à un utilisateur
    public function ajouterPoints(Request $request, $id): JsonResponse
    {
        $request->validate([
            'points' => 'required|integer|min:1',
            'motif' => 'nullable|string|max:255',
        ]);

        $fidelite = Fidelite::findOrFail($id);

        $fidelite->ajouterPoints($request->points);

        // Créer une notification
        $fidelite->utilisateur->notifications()->create([
            'message' => "Vous avez gagné {$request->points} points de fidélité" .
                        ($request->motif ? " : {$request->motif}" : ""),
            'type' => 'fidelite',
            'statut' => 'non_vue'
        ]);

        return response()->json([
            'message' => 'Points ajoutés avec succès',
            'fidelite' => $fidelite
        ]);
    }

    // Dépenser des points
    public function depenserPoints(Request $request, $id): JsonResponse
    {
        $request->validate([
            'points' => 'required|integer|min:1',
            'motif' => 'nullable|string|max:255',
        ]);

        $fidelite = Fidelite::findOrFail($id);

        $success = $fidelite->depenserPoints($request->points);

        if (!$success) {
            return response()->json([
                'message' => 'Points insuffisants'
            ], 400);
        }

        // Créer une notification
        $fidelite->utilisateur->notifications()->create([
            'message' => "Vous avez dépensé {$request->points} points de fidélité" .
                        ($request->motif ? " : {$request->motif}" : ""),
            'type' => 'fidelite',
            'statut' => 'non_vue'
        ]);

        return response()->json([
            'message' => 'Points dépensés avec succès',
            'fidelite' => $fidelite
        ]);
    }

    // Obtenir le programme de fidélité de l'utilisateur connecté
    public function monProgramme(Request $request): JsonResponse
    {
        $user = $request->user();

        $fidelite = Fidelite::where('idUtilisateur', $user->id)->first();

        if (!$fidelite) {
            return response()->json([
                'message' => 'Aucun programme de fidélité trouvé pour cet utilisateur'
            ], 404);
        }

        return response()->json($fidelite);
    }

    // Statistiques de fidélité
    public function statistiques(): JsonResponse
    {
        $totalProgrammes = Fidelite::count();
        $programmesActifs = Fidelite::where('actif', true)->count();
        $totalPoints = Fidelite::sum('points_totaux');
        $moyennePoints = Fidelite::avg('points_totaux');

        $parNiveau = Fidelite::select('niveau')
            ->selectRaw('count(*) as total')
            ->groupBy('niveau')
            ->get();

        return response()->json([
            'total_programmes' => $totalProgrammes,
            'programmes_actifs' => $programmesActifs,
            'total_points' => $totalPoints,
            'moyenne_points' => round($moyennePoints, 2),
            'par_niveau' => $parNiveau
        ]);
    }
}
