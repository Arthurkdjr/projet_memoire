<?php

namespace App\Http\Controllers\API;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Services\NotificationService;
use App\Http\Requests\NotificationRequest;
use Illuminate\Support\Facades\Auth;
use App\Models\Notification;
use Illuminate\Http\JsonResponse;

class NotificationController extends Controller
{
    protected NotificationService $notificationService;

    public function __construct(NotificationService $notificationService)
    {
        $this->notificationService = $notificationService;
    }

    // Récupérer les notifications (toutes pour admin/agent, ou filtrées par utilisateur)
    public function index(Request $request): JsonResponse
    {
        $query = Notification::query();

        if ($request->filled('idUtilisateur')) {
            $query->where('idUtilisateur', $request->idUtilisateur);
        }
        if ($request->filled('type')) {
            $query->where('type', $request->type);
        }
        if ($request->filled('statut')) {
            $query->where('statut', $request->statut);
        }

        $notifications = $query->get();
        return response()->json($notifications);
    }

    public function store(Request $request): JsonResponse
    {
        $request->validate([
            'idUtilisateur' => 'nullable|exists:users,id',
            'message' => 'required|string',
            'type' => 'required|string',
            'statut' => 'nullable|string',
            'cible' => 'nullable|string',
        ]);

        $notification = Notification::create([
            'idUtilisateur' => $request->idUtilisateur,
            'message' => $request->message,
            'type' => $request->type,
            'statut' => $request->statut ?? 'non_vue',
            'cible' => $request->cible,
        ]);

        return response()->json($notification, 201);
    }

    public function show($id)
    {
        $notification = $this->notificationService->getNotificationById($id);
        if (!$notification) {
            return response()->json(['message' => 'Notification non trouvée'], 404);
        }
        return response()->json($notification, 200);
    }

    public function update(NotificationRequest $request, $id)
    {
        $notification = $this->notificationService->updateNotification($id, $request->validated());
        if (!$notification) {
            return response()->json(['message' => 'Notification non trouvée'], 404);
        }
        return response()->json($notification, 200);
    }

    public function destroy($id)
    {
        $deleted = $this->notificationService->deleteNotification($id);
        if (!$deleted) {
            return response()->json(['message' => 'Notification non trouvée ou déjà supprimée'], 404);
        }
        return response()->json(['message' => 'Notification supprimée avec succès'], 200);
    }

    public function nonLues($idUtilisateur): JsonResponse
    {
        $notifications = Notification::where('idUtilisateur', $idUtilisateur)
            ->where('statut', 'non_vue')
            ->get();
        return response()->json($notifications);
    }

    public function notificationsChauffeur(Request $request)
    {
        $user = $request->user();
        $notifications = \App\Models\Notification::where('idUtilisateur', $user->id)
            ->where('type', 'chauffeur')
            ->get();
        return response()->json($notifications);
    }

    // Mes notifications (pour l'utilisateur connecté)
    public function mesNotifications(Request $request)
    {
        $user = $request->user();
        $perPage = $request->get('per_page', 15);
        
        $notifications = Notification::where('idUtilisateur', $user->id)
            ->orderBy('created_at', 'desc')
            ->paginate($perPage);
        
        return response()->json($notifications, 200);
    }

    // Marquer une notification comme lue
    public function marquerCommeLue(Request $request, $id)
    {
        $user = $request->user();
        $notification = Notification::where('id', $id)
            ->where('idUtilisateur', $user->id)
            ->first();
        
        if (!$notification) {
            return response()->json(['message' => 'Notification non trouvée'], 404);
        }
        
        $notification->update(['statut' => 'vue']);
        
        return response()->json(['message' => 'Notification marquée comme lue'], 200);
    }
}
