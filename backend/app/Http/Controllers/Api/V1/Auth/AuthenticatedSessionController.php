<?php

namespace App\Http\Controllers\Api\V1\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\LoginRequest;
use App\Exceptions\ApiException;
use App\Http\Resources\AuthSessionResource;
use App\Services\Api\ApiService;
use App\Services\Api\V1\Auth\AuthService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpFoundation\Response as ResponseAlias;

/**
 * @OA\Tag(name="Authentication", description="Endpoints d'authentification")
 */
class AuthenticatedSessionController extends Controller
{
    public function __construct(private readonly AuthService $authService)
    {
    }

    /**
     * @OA\Post(
     *     path="/api/v1/auth/login",
     *     summary="Authentifier un utilisateur",
     *     tags={"Authentication"},
     *     @OA\RequestBody(required=true, @OA\JsonContent(ref="#/components/schemas/LoginRequest")),
     *     @OA\Response(response=200, description="Connexion réussie"),
     *     @OA\Response(response=422, description="Validation échouée"),
     *     @OA\Response(response=401, description="Identifiants invalides")
     * )
     */
    public function store(LoginRequest $request): JsonResponse
    {
        try {
            $session = AuthSessionResource::make($this->authService->login($request))->toArray($request);

            return ApiService::response([
                'message' => __('messages.auth.authenticated'),
                'data' => $session,
            ]);
        } catch (ApiException $exception) {
            return ApiService::response([
                'message' => $exception->getMessage(),
                'errors' => $exception->context(),
            ], $exception->status());
        } catch (ValidationException $e) {
            $flat = collect($e->errors())->flatten();
            $message = (string) ($flat->first() ?? __('messages.auth.unable_to_authenticate'));

            return ApiService::response([
                'message' => $message,
                'errors' => $e->errors(),
            ], ResponseAlias::HTTP_UNPROCESSABLE_ENTITY);
        } catch (\Throwable $e) {
            report($e);

            return ApiService::response([
                'message' => __('messages.auth.unable_to_authenticate'),
            ], ResponseAlias::HTTP_INTERNAL_SERVER_ERROR);
        }
    }

    /**
     * @OA\Post(
     *     path="/api/v1/auth/logout",
     *     summary="Déconnexion",
     *     tags={"Authentication"},
     *     security={{"BearerAuth":{}}},
     *     @OA\Response(response=200, description="Déconnexion réussie"),
     *     @OA\Response(response=401, description="Utilisateur non authentifié")
     * )
     */
    public function destroy(Request $request): JsonResponse
    {
        try {
            $this->authService->logout($request);

            return ApiService::response([
                'message' => __('messages.auth.logged_out'),
            ]);
        } catch (ApiException $exception) {
            return ApiService::response([
                'message' => $exception->getMessage(),
                'errors' => $exception->context(),
            ], $exception->status());
        } catch (\Throwable $e) {
            report($e);

            return ApiService::response([
                'message' => __('messages.auth.unable_to_logout'),
            ], ResponseAlias::HTTP_INTERNAL_SERVER_ERROR);
        }
    }
}
