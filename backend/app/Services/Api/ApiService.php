<?php

namespace App\Services\Api;

use Illuminate\Http\JsonResponse;

class ApiService
{
    public static function response(array $payload, int $status = 200, array $headers = []): JsonResponse
    {
        // Preserve zero fractions so floats like 140.0 are encoded as 140.0 (tests rely on this)
        return response()->json($payload, $status, $headers, JSON_PRESERVE_ZERO_FRACTION);
    }
}
