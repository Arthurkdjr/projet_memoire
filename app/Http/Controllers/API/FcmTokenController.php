<?php

namespace App\Http\Controllers\API;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;

class FcmTokenController extends Controller
{
    /**
     * Enregistrer ou mettre à jour le token FCM de l'utilisateur connecté
     *
     * @param Request $request
     * @return JsonResponse
     */
    public function store(Request $request): JsonResponse
    {
        $request->validate([
            'fcm_token' => 'required|string|max:255',
        ]);

        $user = Auth::user();
        
        if (!$user) {
            return response()->json([
                'message' => 'Utilisateur non authentifié'
            ], 401);
        }

        $user->fcm_token = $request->fcm_token;
        $user->fcm_token_updated_at = now();
        $user->save();

        Log::info('Token FCM enregistré', [
            'user_id' => $user->id,
            'token_preview' => substr($request->fcm_token, 0, 20) . '...',
        ]);

        return response()->json([
            'message' => 'Token FCM enregistré avec succès',
            'fcm_token_updated_at' => $user->fcm_token_updated_at,
        ], 200);
    }

    /**
     * Supprimer le token FCM de l'utilisateur connecté
     *
     * @param Request $request
     * @return JsonResponse
     */
    public function destroy(Request $request): JsonResponse
    {
        $user = Auth::user();
        
        if (!$user) {
            return response()->json([
                'message' => 'Utilisateur non authentifié'
            ], 401);
        }

        $user->fcm_token = null;
        $user->fcm_token_updated_at = null;
        $user->save();

        return response()->json([
            'message' => 'Token FCM supprimé avec succès'
        ], 200);
    }

    /**
     * Récupérer le token FCM de l'utilisateur connecté
     *
     * @param Request $request
     * @return JsonResponse
     */
    public function show(Request $request): JsonResponse
    {
        $user = Auth::user();
        
        if (!$user) {
            return response()->json([
                'message' => 'Utilisateur non authentifié'
            ], 401);
        }

        return response()->json([
            'has_fcm_token' => !empty($user->fcm_token),
            'fcm_token_updated_at' => $user->fcm_token_updated_at,
        ], 200);
    }
}

