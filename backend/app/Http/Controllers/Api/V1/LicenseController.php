<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Services\Api\ApiService;
use App\Services\License\LicenseService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class LicenseController extends Controller
{
    public function __construct(private readonly LicenseService $service)
    {
    }

    public function status(): JsonResponse
    {
        return ApiService::response([
            'message' => 'License status',
            'data' => [
                'required' => $this->service->isRequired(),
                'status' => $this->service->status(),
            ],
        ]);
    }

    public function activate(Request $request): JsonResponse
    {
        $data = $request->validate([
            'token' => ['required', 'string'],
        ]);
        $status = $this->service->activate($data['token']);
        $ok = ($status['active'] ?? false) === true;
        return ApiService::response([
            'message' => $ok ? 'License activated' : 'License invalid',
            'data' => $status,
        ], $ok ? 200 : 422);
    }
}

