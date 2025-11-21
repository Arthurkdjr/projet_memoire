<?php

namespace App\Helpers;

use Illuminate\Http\JsonResponse;

class ApiResponse
{
    /**
     * Réponse de succès standardisée
     *
     * @param mixed $data
     * @param string $message
     * @param int $statusCode
     * @return JsonResponse
     */
    public static function success($data = null, string $message = 'Opération réussie', int $statusCode = 200): JsonResponse
    {
        $response = [
            'success' => true,
            'message' => $message,
        ];

        if ($data !== null) {
            $response['data'] = $data;
        }

        return response()->json($response, $statusCode);
    }

    /**
     * Réponse d'erreur standardisée
     *
     * @param string $message
     * @param int $statusCode
     * @param mixed $errors
     * @return JsonResponse
     */
    public static function error(string $message = 'Une erreur est survenue', int $statusCode = 400, $errors = null): JsonResponse
    {
        $response = [
            'success' => false,
            'message' => $message,
        ];

        if ($errors !== null) {
            $response['errors'] = $errors;
        }

        return response()->json($response, $statusCode);
    }

    /**
     * Réponse de validation d'erreur
     *
     * @param \Illuminate\Contracts\Validation\Validator $validator
     * @return JsonResponse
     */
    public static function validationError($validator): JsonResponse
    {
        return self::error(
            'Les données fournies sont invalides',
            422,
            $validator->errors()
        );
    }

    /**
     * Réponse "non trouvé"
     *
     * @param string $message
     * @return JsonResponse
     */
    public static function notFound(string $message = 'Ressource non trouvée'): JsonResponse
    {
        return self::error($message, 404);
    }

    /**
     * Réponse "non autorisé"
     *
     * @param string $message
     * @return JsonResponse
     */
    public static function unauthorized(string $message = 'Non autorisé'): JsonResponse
    {
        return self::error($message, 401);
    }

    /**
     * Réponse "interdit"
     *
     * @param string $message
     * @return JsonResponse
     */
    public static function forbidden(string $message = 'Accès interdit'): JsonResponse
    {
        return self::error($message, 403);
    }

    /**
     * Réponse "erreur serveur"
     *
     * @param string $message
     * @return JsonResponse
     */
    public static function serverError(string $message = 'Erreur interne du serveur'): JsonResponse
    {
        return self::error($message, 500);
    }

    /**
     * Réponse avec pagination
     *
     * @param mixed $data
     * @param string $message
     * @return JsonResponse
     */
    public static function paginated($data, string $message = 'Données récupérées avec succès'): JsonResponse
    {
        return response()->json([
            'success' => true,
            'message' => $message,
            'data' => $data->items(),
            'pagination' => [
                'current_page' => $data->currentPage(),
                'per_page' => $data->perPage(),
                'total' => $data->total(),
                'last_page' => $data->lastPage(),
                'from' => $data->firstItem(),
                'to' => $data->lastItem(),
            ],
        ]);
    }
}

