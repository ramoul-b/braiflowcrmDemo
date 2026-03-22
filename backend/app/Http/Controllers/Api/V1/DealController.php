<?php

namespace App\Http\Controllers\Api\V1;

use App\Events\DealStageChanged;
use App\Exceptions\ApiException;
use App\Http\Controllers\Controller;
use App\Http\Requests\MoveDealRequest;
use App\Http\Requests\StoreDealRequest;
use App\Http\Requests\UpdateDealRequest;
use App\Http\Resources\DealResource;
use App\Models\Deal;
use App\Models\Stage;
use App\Models\AuditLog;
use App\Services\Api\ApiService;
use App\Services\DealPositionService;
use App\Services\Api\V1\DealService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response as ResponseAlias;

/**
 * @OA\Tag(name="Deals", description="Gestion des deals / Kanban")
 */
class DealController extends Controller
{
    public function __construct(private readonly DealService $service, private readonly DealPositionService $positions)
    {
        $this->authorizeResource(Deal::class, 'deal');
    }

    /**
     * @OA\Get(
     *     path="/api/v1/deals/{id}",
     *     summary="Récupérer un deal",
     *     tags={"Deals"},
     *     security={{"BearerAuth":{}}},
     *     @OA\Parameter(name="id", in="path", required=true, @OA\Schema(type="string")),
     *     @OA\Response(
     *         response=200,
     *         description="Deal récupéré",
     *         @OA\JsonContent(example={
     *           "message":"Deal retrieved",
     *           "data": {"id":"01DEA111...","name":"Demo Deal","amount":1000,"currency":"EUR","stage_id":"01STG111..."}
     *         })
     *     )
     * )
     */
    public function show(Deal $deal): JsonResponse
    {
        try {
            $deal->load(['owner:id,name', 'team:id,name', 'company:id,name', 'contact:id,first_name,last_name']);
            return ApiService::response([
                'message' => 'Deal retrieved',
                'data' => DealResource::make($deal)->resolve(),
            ]);
        } catch (\Throwable $e) {
            report($e);
            return ApiService::response([
                'message' => 'Unable to retrieve deal',
            ], ResponseAlias::HTTP_INTERNAL_SERVER_ERROR);
        }
    }

    /**
     * @OA\Get(
     *     path="/api/v1/deals",
     *     summary="Lister les deals",
     *     tags={"Deals"},
     *     security={{"BearerAuth":{}}},
     *     @OA\Parameter(name="per_page", in="query", @OA\Schema(type="integer", default=15), example=15),
     *     @OA\Parameter(name="sort", in="query", description="Multi-champs, ex: -created_at,amount", @OA\Schema(type="string"), example="-created_at,amount"),
     *     @OA\Parameter(name="stage_id", in="query", @OA\Schema(type="string"), example="01STG111..."),
     *     @OA\Parameter(name="owner_id", in="query", @OA\Schema(type="integer"), example=3),
     *     @OA\Parameter(name="team_id", in="query", @OA\Schema(type="string"), example="01TEAM111..."),
     *     @OA\Parameter(name="q", in="query", description="Recherche par nom", @OA\Schema(type="string"), example="Demo"),
     *     @OA\Parameter(name="all_teams", in="query", description="Voir toutes équipes (si permission)", @OA\Schema(type="boolean", default=false), example=false),
     *     @OA\Response(
     *         response=200,
     *         description="Liste paginée des deals",
     *         @OA\JsonContent(example={
     *           "message":"Deals retrieved successfully",
     *           "data":{
     *             "data":{
     *               {"id":"01DEA111...","name":"Demo Deal","amount":1000,"currency":"EUR","stage_id":"01STG111...","owner":{"id":3,"name":"Jane Doe"},"team":{"id":"01TEAM...","name":"Sales"}}
     *             },
     *             "meta":{"current_page":1,"per_page":15,"total":1}
     *           }
     *         })
     *     )
     * )
     */
    public function index(Request $request): JsonResponse
    {
        try {
            $perPage = max(1, min((int) $request->query('per_page', 15), 100));

            $deals = $this->service->paginate($perPage, [
                'sort' => $request->query('sort'),
                'pipeline_id' => $request->query('pipeline_id'),
                'stage_id' => $request->query('stage_id'),
                'owner_id' => $request->query('owner_id'),
                'team_id' => $request->query('team_id'),
                'q' => $request->query('q'),
                'all_teams' => $request->boolean('all_teams', false),
            ]);

            $payload = DealResource::collection($deals)->response()->getData(true);

            return ApiService::response([
                'message' => 'Deals retrieved successfully',
                'data' => $payload,
            ]);
        } catch (\Throwable $e) {
            report($e);
            return ApiService::response([
                'message' => 'Unable to retrieve deals',
            ], ResponseAlias::HTTP_INTERNAL_SERVER_ERROR);
        }
    }

    /**
     * @OA\Post(
     *     path="/api/v1/deals",
     *     summary="Créer un deal",
     *     tags={"Deals"},
     *     security={{"BearerAuth":{}}},
     *     @OA\RequestBody(required=true, @OA\JsonContent(ref="#/components/schemas/StoreDealRequest")),
     *     @OA\Response(
     *         response=201,
     *         description="Deal créé",
     *         @OA\JsonContent(example={
     *           "message":"Deal created",
     *           "data": {"id":"01DEA111...","name":"Demo Deal","amount":1000,"currency":"EUR","stage_id":"01STG111..."}
     *         })
     *     )
     * )
     */
    public function store(StoreDealRequest $request): JsonResponse
    {
        try {
            $data = $request->validated();
            $data['currency'] = strtoupper($data['currency'] ?? 'EUR');
            $deal = Deal::create($data)->load(['owner:id,name', 'team:id,name']);

            return ApiService::response([
                'message' => 'Deal created',
                'data' => DealResource::make($deal)->resolve(),
            ], ResponseAlias::HTTP_CREATED);
        } catch (\Throwable $e) {
            report($e);
            return ApiService::response([
                'message' => 'Unable to create deal',
            ], ResponseAlias::HTTP_INTERNAL_SERVER_ERROR);
        }
    }

    /**
     * @OA\Put(
     *     path="/api/v1/deals/{id}",
     *     summary="Mettre à jour un deal",
     *     tags={"Deals"},
     *     security={{"BearerAuth":{}}},
     *     @OA\Parameter(name="id", in="path", required=true, @OA\Schema(type="string")),
     *     @OA\RequestBody(required=true, @OA\JsonContent(ref="#/components/schemas/UpdateDealRequest")),
     *     @OA\Response(
     *         response=200,
     *         description="Deal mis à jour",
     *         @OA\JsonContent(example={
     *           "message":"Deal updated",
     *           "data": {"id":"01DEA111...","name":"Demo Deal","stage_id":"01STG222..."}
     *         })
     *     )
     * )
     */
    public function update(UpdateDealRequest $request, Deal $deal): JsonResponse
    {
        try {
            $data = $request->validated();
            if (isset($data['currency'])) {
                $data['currency'] = strtoupper($data['currency']);
            }
            $oldStage = (string) $deal->stage_id;

            // If stage changes, perform atomic move (append in target)
            if (isset($data['stage_id']) && $data['stage_id'] !== $oldStage) {
                $newStageId = (string) $data['stage_id'];
                unset($data['stage_id'], $data['pipeline_id']); // handled by position service

                $deal = $this->positions->move($deal, $newStageId, null);

                // Save other updates (if any)
                if (! empty($data)) {
                    $deal->fill($data);
                    $deal->save();
                }
            } else {
                $deal->update($data);
            }
            $deal->load(['owner:id,name', 'team:id,name']);

            if (isset($newStageId) && $newStageId !== $oldStage) {
                event(new DealStageChanged($deal, $oldStage, $deal->stage_id));
                $user = $request->user();
                AuditLog::create([
                    'account_id' => $user->account_id,
                    'team_id' => $user->team_id,
                    'user_id' => $user->id,
                    'action' => 'deal.stage_changed',
                    'subject_type' => Deal::class,
                    'subject_id' => $deal->id,
                    'properties' => [
                        'old_stage_id' => $oldStage,
                        'new_stage_id' => $deal->stage_id,
                    ],
                ]);
            }

            return ApiService::response([
                'message' => 'Deal updated',
                'data' => DealResource::make($deal)->resolve(),
            ]);
        } catch (\Throwable $e) {
            report($e);
            return ApiService::response([
                'message' => 'Unable to update deal',
            ], ResponseAlias::HTTP_INTERNAL_SERVER_ERROR);
        }
    }

    /**
     * @OA\Delete(
     *     path="/api/v1/deals/{id}",
     *     summary="Supprimer un deal",
     *     tags={"Deals"},
     *     security={{"BearerAuth":{}}},
     *     @OA\Parameter(name="id", in="path", required=true, @OA\Schema(type="string")),
     *     @OA\Response(response=204, description="Deal supprimé")
     * )
     */
    public function destroy(Deal $deal): \Illuminate\Http\Response
    {
        $deal->delete();
        return response()->noContent();
    }

    /**
     * @OA\Patch(
     *     path="/api/v1/deals/{id}/move",
     *     summary="Déplacer un deal (changement de stage/ordre)",
     *     tags={"Deals"},
     *     security={{"BearerAuth":{}}},
     *     @OA\Parameter(name="id", in="path", required=true, @OA\Schema(type="string")),
     *     @OA\RequestBody(required=true, @OA\JsonContent(ref="#/components/schemas/MoveDealRequest")),
     *     @OA\Response(
     *         response=200,
     *         description="Deal déplacé",
     *         @OA\JsonContent(example={
     *           "message":"Deal moved",
     *           "data": {"id":"01DEA111...","stage_id":"01STG222...","position":0}
     *         })
     *     )
     * )
     */
    public function move(MoveDealRequest $request, Deal $deal): JsonResponse
    {
        $this->authorize('update', $deal);

        $data = $request->validated();
        $oldStage = (string) $deal->stage_id;

        $deal = $this->positions->move($deal, (string) $data['stage_id'], $data['position'] ?? null);

        if ($oldStage !== (string) $deal->stage_id) {
            event(new DealStageChanged($deal, $oldStage, $deal->stage_id));
            $user = $request->user();
            AuditLog::create([
                'account_id' => $user->account_id,
                'team_id' => $user->team_id,
                'user_id' => $user->id,
                'action' => 'deal.stage_changed',
                'subject_type' => Deal::class,
                'subject_id' => $deal->id,
                'properties' => [
                    'old_stage_id' => $oldStage,
                    'new_stage_id' => $deal->stage_id,
                ],
            ]);
        }

        return ApiService::response([
            'message' => 'Deal moved',
            'data' => DealResource::make($deal->fresh(['owner:id,name','team:id,name']))->resolve(),
        ]);
    }
}
