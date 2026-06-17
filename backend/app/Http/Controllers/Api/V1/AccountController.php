<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Services\Api\ApiService;
use App\Services\Features\FeatureService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class AccountController extends Controller
{
    /**
     * @OA\Get(
     *     path="/api/v1/me",
     *     summary="Profil de l'utilisateur courant",
     *     tags={"Account"},
     *     security={{"BearerAuth":{}}},
     *     @OA\Response(response=200, description="Profil et permissions"),
     *     @OA\Response(response=401, description="Non authentifié")
     * )
     */   
    public function me(Request $request): JsonResponse
    {
        $user = $request->user();
        $features = app(FeatureService::class);

        $user->load(['account', 'team:id,name', 'roles:id,name']);

        $payload = [
            'id' => $user->id,
            'name' => $user->name,
            'email' => $user->email,
            'account' => [
                'id' => $user->account->id,
                'name' => $user->account->name,
                'locale' => $user->account->locale,
                'currency' => $user->account->currency,
                'country_code' => $user->account->country_code,
                'tax_pack' => $user->account->tax_pack,
                'feature_flags' => [
                    'automations' => $features->enabled('automations', $user->account),
                    'agents_ai' => $features->enabled('agents_ai', $user->account),
                    'agents_ai_auto' => $features->enabled('agents_ai_auto', $user->account),
                ],
                'feature_quotas' => [
                    'automations' => $features->limits('automations', $user->account),
                    'agents_ai' => $features->limits('agents_ai', $user->account),
                    'agents_ai_auto' => $features->limits('agents_ai_auto', $user->account),
                ],
            ],
            'team' => $user->team ? [
                'id' => $user->team->id,
                'name' => $user->team->name,
            ] : null,
            'roles' => $user->roles->pluck('name')->unique()->values()->all(),
            'permissions' => $user->getAllPermissions()->pluck('name')->unique()->values()->all(),
        ];

        return ApiService::response([
            'message' => __('messages.profile.retrieved'),
            'data' => $payload,
        ]);
    }

    /**
     * List teams available to the current user (account scope).
     */
    public function teams(Request $request): JsonResponse
    {
        $teams = \App\Models\Team::query()
            ->where('account_id', $request->user()->account_id)
            ->orderBy('name')
            ->get(['id','name','is_default']);

        return ApiService::response([
            'message' => __('messages.teams.retrieved'),
            'data' => $teams->map(fn ($t) => [
                'id' => $t->id,
                'name' => $t->name,
                'is_default' => (bool) $t->is_default,
            ])->values()->all(),
        ]);
    }

    /**
     * Switch the current team for the user.
     */
    public function switchTeam(Request $request): JsonResponse
    {
        $data = $request->validate([
            'team_id' => ['required', 'string'],
        ]);

        $team = \App\Models\Team::query()
            ->where('account_id', $request->user()->account_id)
            ->whereKey($data['team_id'])
            ->first();

        if (! $team) {
            return ApiService::response([
                'message' => __('messages.teams.not_found'),
            ], 404);
        }

        $user = $request->user();
        $features = app(FeatureService::class);
        $user->update(['team_id' => $team->id]);

        // Return refreshed profile
        $user->load(['account', 'team:id,name', 'roles:id,name']);
        $payload = [
            'id' => $user->id,
            'name' => $user->name,
            'email' => $user->email,
            'account' => [
                'id' => $user->account->id,
                'name' => $user->account->name,
                'locale' => $user->account->locale,
                'currency' => $user->account->currency,
                'feature_flags' => [
                    'automations' => $features->enabled('automations', $user->account),
                    'agents_ai' => $features->enabled('agents_ai', $user->account),
                    'agents_ai_auto' => $features->enabled('agents_ai_auto', $user->account),
                ],
                'feature_quotas' => [
                    'automations' => $features->limits('automations', $user->account),
                    'agents_ai' => $features->limits('agents_ai', $user->account),
                    'agents_ai_auto' => $features->limits('agents_ai_auto', $user->account),
                ],
            ],
            'team' => $user->team ? [
                'id' => $user->team->id,
                'name' => $user->team->name,
            ] : null,
            'roles' => $user->roles->pluck('name')->unique()->values()->all(),
            'permissions' => $user->getAllPermissions()->pluck('name')->unique()->values()->all(),
        ];

        return ApiService::response([
            'message' => __('messages.profile.retrieved'),
            'data' => $payload,
        ]);
    }
}
