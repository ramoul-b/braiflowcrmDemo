<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\Sector;
use App\Services\Api\ApiService;
use Illuminate\Http\JsonResponse;

class SectorController extends Controller
{
    public function index(): JsonResponse
    {
        $items = Sector::query()->orderBy('name')->get(['id','name','slug']);
        return ApiService::response([
            'message' => __('messages.sectors.listed'),
            'data' => $items,
        ]);
    }
}

