<?php

namespace App\Http\Controllers\Api\V1\Auth;

use App\Http\Controllers\Controller;
use App\Services\Api\ApiService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response as ResponseAlias;

class EmailVerificationNotificationController extends Controller
{
    /**
     * @OA\Post(
     *     path="/api/v1/auth/email/verification-notification",
     *     summary="Envoyer une nouvelle vérification",
     *     tags={"Authentication"},
     *     security={{"BearerAuth":{}}},
     *     @OA\Response(response=200, description="Notification envoyée"),
     *     @OA\Response(response=409, description="Email déjà vérifié")
     * )
     */
    public function store(Request $request): JsonResponse
    {
        try {
            if ($request->user()->hasVerifiedEmail()) {
                return ApiService::response([
                    'message' => __('messages.auth.email_already_verified'),
                ]);
            }

            $user = $request->user();
            $locale = $user->account->locale ?? app()->getLocale();

            // Force locale on verification notification
            $user->notify((new \App\Notifications\VerifyEmailNotification())->locale($locale));

            return ApiService::response([
                'message' => __('messages.auth.verification_link_sent'),
            ]);
        } catch (\Throwable $e) {
            report($e);

            return ApiService::response([
                'message' => __('messages.auth.unable_to_send_verification_email'),
            ], ResponseAlias::HTTP_INTERNAL_SERVER_ERROR);
        }
    }
}
