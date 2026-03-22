<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\Pipeline;
use App\Models\Deal;
use App\Services\Api\ApiService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class PipelineController extends Controller
{
    /**
     * @OA\Get(
     *     path="/api/v1/pipelines",
     *     summary="Lister les pipelines",
     *     tags={"Deals"},
     *     security={{"BearerAuth":{}}},
     *     @OA\Parameter(name="lang", in="query", required=false, description="Langue des messages (en|fr|it)", @OA\Schema(type="string"), example="fr"),
     *     @OA\Response(
     *         response=200,
     *         description="Liste des pipelines",
     *         @OA\JsonContent(example={
     *             "message": "Pipelines retrieved successfully",
     *             "data": {
     *               {"id":"01PIP111...","name":"Default","stages":{{"id":"01STG111...","name":"New","position":0}}}
     *             }
     *         })
     *     )
     * )
     */
    public function index(): JsonResponse
    {
        $pipelines = Pipeline::query()->with(['stages'])->orderBy('name')->get();

        $data = $pipelines->map(fn (Pipeline $p) => [
            'id' => $p->id,
            'name' => $p->name,
            'stages' => $p->stages->map(fn ($s) => [
                'id' => $s->id,
                'name' => $s->name,
                'position' => $s->position,
            ])->values()->all(),
        ])->values()->all();

        return ApiService::response([
            'message' => 'Pipelines retrieved successfully',
            'data' => $data,
        ]);
    }

    /**
     * @OA\Get(
     *     path="/api/v1/pipelines/{id}/stages",
     *     summary="Lister les étapes d'un pipeline",
     *     tags={"Deals"},
     *     security={{"BearerAuth":{}}},
     *     @OA\Parameter(name="id", in="path", required=true, @OA\Schema(type="string")),
     *     @OA\Response(
     *         response=200,
     *         description="Liste des étapes",
     *         @OA\JsonContent(example={
     *             "message":"Stages retrieved successfully",
     *             "data": {
     *               {"id":"01STG111...","name":"New","position":0},
     *               {"id":"01STG222...","name":"Qualified","position":2}
     *             }
     *         })
     *     )
     * )
     */
    public function stages(Pipeline $pipeline): JsonResponse
    {
        $stages = $pipeline->stages()->orderBy('position')->get()->map(fn ($s) => [
            'id' => $s->id,
            'name' => $s->name,
            'position' => $s->position,
        ])->values()->all();

        return ApiService::response([
            'message' => 'Stages retrieved successfully',
            'data' => $stages,
        ]);
    }

    /**
     * @OA\Get(
     *     path="/api/v1/pipelines/{id}/kanban",
     *     summary="Board Kanban: deals groupés par étapes",
     *     tags={"Deals"},
     *     security={{"BearerAuth":{}}},
     *     @OA\Parameter(name="id", in="path", required=true, @OA\Schema(type="string")),
     *     @OA\Parameter(name="team_id", in="query", required=false, @OA\Schema(type="string"), example="01TEAM..."),
     *     @OA\Parameter(name="owner_id", in="query", required=false, @OA\Schema(type="integer"), example=3),
     *     @OA\Parameter(name="q", in="query", required=false, description="Recherche sur le nom du deal", @OA\Schema(type="string"), example="Demo"),
     *     @OA\Parameter(name="all_teams", in="query", required=false, @OA\Schema(type="boolean", default=false)),
     *     @OA\Response(response=200, description="Colonnes avec les deals"),
     * )
     */
    public function kanban(Request $request, Pipeline $pipeline): JsonResponse
    {
        $user = $request->user();
        $teamId = (string) $request->query('team_id', '');
        $ownerId = $request->query('owner_id');
        $q = (string) $request->query('q', '');
        $allTeams = $request->boolean('all_teams', false);

        $stages = $pipeline->stages()->orderBy('position')->get();

        $columns = $stages->map(function ($stage) use ($user, $teamId, $ownerId, $q, $allTeams) {
            $deals = Deal::query()
                ->where('pipeline_id', $stage->pipeline_id)
                ->where('stage_id', $stage->id);

            if ($teamId !== '') {
                $deals->where('team_id', $teamId);
            } else {
                if ($user && ! ($allTeams && $user->can('deals.view_all'))) {
                    $deals->where('team_id', $user->team_id);
                }
            }

            if (! empty($ownerId)) {
                $deals->where('owner_id', $ownerId);
            }
            if ($q !== '') {
                $deals->where('name', 'like', "%{$q}%");
            }

            $deals->orderBy('position')->latest();

            $cards = $deals->with(['owner:id,name', 'team:id,name', 'company:id,name', 'contact:id,first_name,last_name'])->get()->map(fn ($d) => [
                'id' => $d->id,
                'name' => $d->name,
                'amount' => (float) $d->amount,
                'currency' => $d->currency,
                'position' => (int) $d->position,
                'owner' => $d->relationLoaded('owner') ? ['id' => $d->owner->id, 'name' => $d->owner->name] : null,
                'team' => $d->relationLoaded('team') ? ['id' => $d->team->id, 'name' => $d->team->name] : null,
                'company' => $d->relationLoaded('company') && $d->company ? ['id' => $d->company->id, 'name' => $d->company->name] : null,
                'contact' => $d->relationLoaded('contact') && $d->contact ? [
                    'id' => $d->contact->id,
                    'name' => trim(($d->contact->first_name ?? '') . ' ' . ($d->contact->last_name ?? '')) ?: (string) $d->contact->id,
                ] : null,
            ])->values()->all();

            return [
                'id' => $stage->id,
                'name' => $stage->name,
                'position' => (int) $stage->position,
                'deals' => $cards,
            ];
        })->values()->all();

        return ApiService::response([
            'message' => 'Kanban retrieved successfully',
            'data' => $columns,
        ]);
    }
}
