<?php

namespace App\Http\Controllers\Api\V1\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\ResetPasswordRequest;
use App\Services\Api\ApiService;
use App\Services\Api\V1\Auth\PasswordService;
use Illuminate\Http\JsonResponse;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpFoundation\Response as ResponseAlias;

class NewPasswordController extends Controller
{
    public function __construct(private readonly PasswordService $passwordService)
    {
    }

    /**
     * @OA\Post(
     *     path="/api/v1/auth/reset-password",
     *     summary="Réinitialiser un mot de passe",
     *     tags={"Authentication"},
     *     @OA\RequestBody(required=true, @OA\JsonContent(ref="#/components/schemas/ResetPasswordRequest")),
     *     @OA\Response(response=200, description="Mot de passe réinitialisé"),
     *     @OA\Response(response=422, description="Validation échouée")
     * )
     */
    public function store(ResetPasswordRequest $request): JsonResponse
    {
        try {
            $status = $this->passwordService->reset($request);

            return ApiService::response([
                'message' => $status,
            ]);
        } catch (ValidationException $e) {
            return ApiService::response([
                'message' => (string) (collect($e->errors())->flatten()->first() ?? __('messages.auth.unable_to_reset_password')),
                'errors' => $e->errors(),
            ], ResponseAlias::HTTP_UNPROCESSABLE_ENTITY);
        } catch (\Throwable $e) {
            report($e);

            return ApiService::response([
                'message' => __('messages.auth.unable_to_reset_password'),
            ], ResponseAlias::HTTP_INTERNAL_SERVER_ERROR);
        }
    }
}
