<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Services\Api\ApiService;
use App\Services\Dashboard\DashboardConfigService;
use App\Services\Dashboard\DashboardWidgetService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class DashboardController extends Controller
{
    public function __construct(
        private readonly DashboardConfigService $configService,
        private readonly DashboardWidgetService $widgetService,
    ) {}

    public function config(Request $request): JsonResponse
    {
        /** @var \App\Models\User $user */
        $user = $request->user();

        return ApiService::response([
            'message' => 'Dashboard config loaded',
            'data' => $this->configService->forUser($user),
        ]);
    }

    public function saveOverrides(Request $request): JsonResponse
    {
        /** @var \App\Models\User $user */
        $user = $request->user();

        $data = $request->validate([
            'hiddenKeys' => ['sometimes', 'array', 'max:100'],
            'hiddenKeys.*' => ['string', 'max:120'],
            'order' => ['sometimes', 'array', 'max:100'],
            'order.*' => ['string', 'max:120'],
        ]);

        $saved = $this->configService->saveOverrides($user, [
            'hiddenKeys' => (array) ($data['hiddenKeys'] ?? []),
            'order' => (array) ($data['order'] ?? []),
        ]);

        return ApiService::response([
            'message' => 'Overrides saved',
            'data' => $saved,
        ]);
    }

    public function widgets(Request $request): JsonResponse
    {
        /** @var \App\Models\User $user */
        $user = $request->user();

        $request->validate([
            'keys' => ['required'],
            'all_teams' => ['sometimes', 'boolean'],
            'allTeams' => ['sometimes', 'boolean'],
        ]);

        $rawKeys = $request->query('keys');
        $keys = is_array($rawKeys)
            ? $rawKeys
            : explode(',', (string) $rawKeys);

        $keys = collect($keys)
            ->map(static fn ($key): string => trim((string) $key))
            ->filter(static fn (string $key): bool => $key !== '')
            ->unique()
            ->take(30)
            ->values()
            ->all();

        $allTeams = $request->boolean('all_teams', false) || $request->boolean('allTeams', false);
        $items = $this->widgetService->resolve($user, $keys, $allTeams);

        return ApiService::response([
            'message' => 'Dashboard widgets loaded',
            'data' => [
                'items' => $items,
            ],
        ]);
    }

    public function widget(Request $request, string $key): JsonResponse
    {
        /** @var \App\Models\User $user */
        $user = $request->user();

        $request->validate([
            'all_teams' => ['sometimes', 'boolean'],
            'allTeams' => ['sometimes', 'boolean'],
        ]);

        $allTeams = $request->boolean('all_teams', false) || $request->boolean('allTeams', false);
        $item = $this->widgetService->resolveWidget($user, trim($key), $allTeams);

        if ($item === null) {
            return ApiService::response([
                'message' => 'Widget not available',
                'data' => null,
            ], 404);
        }

        return ApiService::response([
            'message' => 'Dashboard widget loaded',
            'data' => $item,
        ]);
    }
}
