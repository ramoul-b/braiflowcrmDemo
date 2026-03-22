<?php

namespace App\Http\Controllers\Api\V1\Auth;

use App\Http\Controllers\Controller;
use App\Exceptions\ApiException;
use App\Http\Requests\Auth\RegisterRequest;
use App\Http\Resources\AuthSessionResource;
use App\Services\Api\ApiService;
use App\Services\Api\V1\Auth\RegistrationService;
use Illuminate\Http\JsonResponse;
use Symfony\Component\HttpFoundation\Response as ResponseAlias;

class RegisteredUserController extends Controller
{
    public function __construct(private readonly RegistrationService $registrationService)
    {
    }

    /**
     * @OA\Post(
     *     path="/api/v1/auth/register",
     *     summary="Inscrire un nouveau tenant",
     *     tags={"Authentication"},
     *     @OA\RequestBody(required=true, @OA\JsonContent(ref="#/components/schemas/RegisterRequest")),
     *     @OA\Response(response=201, description="Utilisateur et tenant créés"),
     *     @OA\Response(response=422, description="Validation échouée")
     * )
     */
    public function store(RegisterRequest $request): JsonResponse
    {
        try {
            $session = AuthSessionResource::make($this->registrationService->register($request->validated()))
                ->toArray($request);

            return ApiService::response([
                'message' => __('messages.auth.tenant_registered'),
                'data' => $session,
            ], ResponseAlias::HTTP_CREATED);
        } catch (ApiException $exception) {
            return ApiService::response([
                'message' => $exception->getMessage(),
                'errors' => $exception->context(),
            ], $exception->status());
        } catch (\Throwable $e) {
            report($e);

            return ApiService::response([
                'message' => __('messages.auth.unable_to_register_tenant'),
            ], ResponseAlias::HTTP_INTERNAL_SERVER_ERROR);
        }
    }
}
