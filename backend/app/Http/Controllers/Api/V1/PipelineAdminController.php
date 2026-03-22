<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\Deal;
use App\Models\Pipeline;
use App\Models\Team;
use App\Models\Stage;
use App\Services\Api\ApiService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class PipelineAdminController extends Controller
{
    public function store(Request $request): JsonResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:160'],
            'team_id' => ['nullable', 'string'],
        ]);

        $user = $request->user();
        $attrs = [
            'account_id' => $user->account_id,
            'name' => $data['name'],
        ];
        if (!empty($data['team_id'])) {
            $team = Team::query()
                ->where('account_id', $user->account_id)
                ->whereKey($data['team_id'])
                ->first();
            if (! $team) {
                return ApiService::response([
                    'message' => __('messages.validation.invalid_team'),
                ], 422);
            }
            $attrs['team_id'] = $team->id;
        }

        // Enforce unique name per account (matches DB unique index)
        $exists = Pipeline::query()->where('account_id', $user->account_id)->where('name', $data['name'])->exists();
        if ($exists) {
            return ApiService::response([
                'message' => __('messages.pipelines.exists'),
            ], 409);
        }

        /** @var Pipeline $pipeline */
        $pipeline = Pipeline::query()->create($attrs);

        return ApiService::response([
            'message' => __('messages.pipelines.created'),
            'data' => [
                'id' => $pipeline->id,
                'name' => $pipeline->name,
                'team_id' => $pipeline->team_id,
            ],
        ], 201);
    }

    public function update(Request $request, Pipeline $pipeline): JsonResponse
    {
        abort_unless($pipeline->account_id === $request->user()->account_id, 404);
        $data = $request->validate([
            'name' => ['required', 'string', 'max:160'],
        ]);
        $pipeline->update(['name' => $data['name']]);
        return ApiService::response([
            'message' => __('messages.pipelines.updated'),
            'data' => [
                'id' => $pipeline->id,
                'name' => $pipeline->name,
                'team_id' => $pipeline->team_id,
            ],
        ]);
    }

    public function destroy(Request $request, Pipeline $pipeline): \Illuminate\Http\Response
    {
        abort_unless($pipeline->account_id === $request->user()->account_id, 404);
        // Prevent deletion if deals exist in any stage of the pipeline
        $hasDeals = Deal::query()->where('pipeline_id', $pipeline->id)->exists();
        if ($hasDeals) {
            return response()->noContent(422);
        }
        DB::transaction(function () use ($pipeline): void {
            $pipeline->stages()->delete();
            $pipeline->delete();
        });
        return response()->noContent();
    }

    public function storeStage(Request $request, Pipeline $pipeline): JsonResponse
    {
        abort_unless($pipeline->account_id === $request->user()->account_id, 404);
        $data = $request->validate([
            'name' => ['required', 'string', 'max:160'],
        ]);
        $max = (int) $pipeline->stages()->max('position');
        /** @var Stage $stage */
        $stage = Stage::query()->create([
            'account_id' => $pipeline->account_id,
            'pipeline_id' => $pipeline->id,
            'name' => $data['name'],
            'position' => $max + 1,
        ]);
        return ApiService::response([
            'message' => __('messages.stages.created'),
            'data' => [
                'id' => $stage->id,
                'name' => $stage->name,
                'position' => (int) $stage->position,
            ],
        ], 201);
    }

    public function updateStage(Request $request, Stage $stage): JsonResponse
    {
        abort_unless($stage->account_id === $request->user()->account_id, 404);
        $data = $request->validate([
            'name' => ['required', 'string', 'max:160'],
        ]);
        $stage->update(['name' => $data['name']]);
        return ApiService::response([
            'message' => __('messages.stages.updated'),
            'data' => [
                'id' => $stage->id,
                'name' => $stage->name,
                'position' => (int) $stage->position,
            ],
        ]);
    }

    public function destroyStage(Request $request, Stage $stage): \Illuminate\Http\Response
    {
        abort_unless($stage->account_id === $request->user()->account_id, 404);
        $hasDeals = Deal::query()->where('stage_id', $stage->id)->exists();
        if ($hasDeals) {
            return response()->noContent(422);
        }
        $stage->delete();
        return response()->noContent();
    }

    public function reorderStages(Request $request, Pipeline $pipeline): JsonResponse
    {
        abort_unless($pipeline->account_id === $request->user()->account_id, 404);
        $data = $request->validate([
            'order' => ['required', 'array'], // array of stage IDs in desired order
            'order.*' => ['string'],
        ]);
        $ids = array_values(array_unique(array_map('strval', $data['order'] ?? [])));
        $stages = $pipeline->stages()->get(['id']);
        $map = [];
        $pos = 0;
        foreach ($ids as $id) { if ($stages->contains('id', $id)) { $map[$id] = $pos++; } }
        foreach ($stages as $s) { if (!array_key_exists($s->id, $map)) { $map[$s->id] = $pos++; } }
        foreach ($map as $id => $position) {
            Stage::query()->where('id', $id)->update(['position' => $position]);
        }
        return ApiService::response([
            'message' => __('messages.stages.updated'),
        ]);
    }
}
