<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Laravel\Sanctum\NewAccessToken;

class AuthSessionResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        /** @var array{token: string|NewAccessToken, user: \App\Models\User} $payload */
        $payload = $this->resource;

        $token = $payload['token'];
        $accessToken = $token instanceof NewAccessToken ? $token->plainTextToken : (string) $token;

        $expiresAt = $token instanceof NewAccessToken
            ? optional($token->accessToken->expires_at)->toISOString()
            : null;

        return [
            'token' => [
                'access_token' => $accessToken,
                'token_type' => 'Bearer',
                'expires_at' => $expiresAt,
            ],
            'user' => UserResource::make($payload['user'])->toArray($request),
        ];
    }
}
