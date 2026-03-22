<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreActivityRequest;
use App\Http\Requests\UpdateActivityRequest;
use App\Models\Activity;
use App\Services\Api\ApiService;
use App\Jobs\SendActivityReminder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response as ResponseAlias;

class ActivityController extends Controller
{
    public function __construct()
    {
        $this->authorizeResource(Activity::class, 'activity');
    }

    /**
     * @OA\Get(
     *     path="/api/v1/activities",
     *     summary="Lister les activités",
     *     tags={"Activities"},
     *     security={{"BearerAuth":{}}},
     *     @OA\Parameter(name="per_page", in="query", @OA\Schema(type="integer", default=15), example=15),
     *     @OA\Parameter(name="team_id", in="query", @OA\Schema(type="string"), example="01TEAM..."),
     *     @OA\Parameter(name="owner_id", in="query", @OA\Schema(type="integer"), example=3),
     *     @OA\Parameter(name="status", in="query", @OA\Schema(type="string", enum={"open","closed"}), example="open"),
     *     @OA\Parameter(name="type", in="query", @OA\Schema(type="string", enum={"task","call","email"}), example="task"),
     *     @OA\Parameter(name="due_from", in="query", @OA\Schema(type="string", format="date-time"), example="2025-10-01T00:00:00Z"),
     *     @OA\Parameter(name="due_to", in="query", @OA\Schema(type="string", format="date-time"), example="2025-10-31T23:59:59Z"),
     *     @OA\Parameter(name="q", in="query", @OA\Schema(type="string"), example="call back"),
     *     @OA\Parameter(name="related_type", in="query", @OA\Schema(type="string"), example="deals"),
     *     @OA\Parameter(name="related_id", in="query", @OA\Schema(type="string"), example="01DEA..."),
     *     @OA\Parameter(name="all_teams", in="query", @OA\Schema(type="boolean", default=false), example=false),
     *     @OA\Response(
     *         response=200,
     *         description="Liste paginée",
     *         @OA\JsonContent(example={
     *             "message": "Activities retrieved successfully",
     *             "data": {
     *               "data": { {"id":"01ACT111...","type":"task","subject":"Call back","due_at": "2025-10-20T10:00:00Z"} },
     *               "meta": {"current_page":1,"per_page":15,"total":1}
     *             }
     *         })
     *     )
     * )
     */
    public function index(Request $request): JsonResponse
    {
        $perPage = max(1, min((int) $request->query('per_page', 15), 100));
        $query = Activity::query()->with(['owner:id,name', 'team:id,name']);

        $user = $request->user();
        $allTeams = $request->boolean('all_teams', false);
        if ($user && ! $request->filled('team_id') && ! ($allTeams && $user->can('activities.view_all'))) {
            $query->where('team_id', $user->team_id);
        }
        if ($request->filled('team_id')) {
            $query->where('team_id', $request->query('team_id'));
        }
        if ($request->filled('owner_id')) {
            $query->where('owner_id', $request->query('owner_id'));
        }
        if ($request->filled('related_type') && $request->filled('related_id')) {
            $query->where('related_type', $request->query('related_type'))
                ->where('related_id', $request->query('related_id'));
        }
        if ($request->filled('status')) {
            $status = (string) $request->query('status');
            if ($status === 'open') {
                $query->whereNull('done_at');
            } elseif ($status === 'closed') {
                $query->whereNotNull('done_at');
            }
        }
        if ($request->filled('type')) {
            $query->where('type', $request->query('type'));
        }
        if ($request->filled('q')) {
            $q = (string) $request->query('q');
            $query->where(function ($sub) use ($q) {
                $sub->where('subject', 'like', '%'.$q.'%')
                    ->orWhere('notes', 'like', '%'.$q.'%');
            });
        }
        if ($request->filled('due_from')) {
            $query->where('due_at', '>=', $request->query('due_from'));
        }
        if ($request->filled('due_to')) {
            $query->where('due_at', '<=', $request->query('due_to'));
        }

        if ($request->filled('due_from') || $request->filled('due_to')) {
            $query->orderBy('due_at');
        } else {
            $query->latest();
        }

        $activities = $query->paginate($perPage);

        $payload = [
            'data' => $activities->through(fn ($a) => [
                'id' => $a->id,
                'type' => $a->type,
                'subject' => $a->subject,
                'due_at' => optional($a->due_at)->toISOString(),
                'done_at' => optional($a->done_at)->toISOString(),
                'related_type' => $a->related_type,
                'related_id' => $a->related_id,
                'notes' => $a->notes,
                'owner' => $a->relationLoaded('owner') ? ['id' => $a->owner->id, 'name' => $a->owner->name] : null,
                'team' => $a->relationLoaded('team') ? ['id' => $a->team->id, 'name' => $a->team->name] : null,
            ])->items(),
            'meta' => [
                'current_page' => $activities->currentPage(),
                'per_page' => $activities->perPage(),
                'total' => $activities->total(),
            ],
        ];

        return ApiService::response([
            'message' => 'Activities retrieved successfully',
            'data' => $payload,
        ]);
    }

    /**
     * @OA\Post(
     *     path="/api/v1/activities",
     *     summary="Créer une activité",
     *     tags={"Activities"},
     *     security={{"BearerAuth":{}}},
     *     @OA\RequestBody(required=true, @OA\JsonContent(ref="#/components/schemas/StoreActivityRequest")),
     *     @OA\Response(response=201, description="Créée",
     *         @OA\JsonContent(example={
     *           "message":"Activity created",
     *           "data": {"id":"01ACT111...","type":"task","subject":"Call back"}
     *         })
     *     )
     * )
     */
    public function store(StoreActivityRequest $request): JsonResponse
    {
        $data = $request->validated();
        $activity = Activity::query()->create($data);

        if ($activity->due_at) {
            // Planifier un rappel simple avant l'échéance (ex: 5 min avant)
            $delayAt = optional($activity->due_at)->subMinutes(5);
            if ($delayAt) {
                SendActivityReminder::dispatch($activity->id)->delay($delayAt);
                $activity->forceFill(['reminder_enqueued_at' => now()])->save();
            }
        }

        return ApiService::response([
            'message' => 'Activity created',
            'data' => [
                'id' => $activity->id,
                'type' => $activity->type,
                'subject' => $activity->subject,
                'due_at' => optional($activity->due_at)->toISOString(),
                'done_at' => optional($activity->done_at)->toISOString(),
                'related_type' => $activity->related_type,
                'related_id' => $activity->related_id,
                'notes' => $activity->notes,
            ],
        ], ResponseAlias::HTTP_CREATED);
    }

    /**
     * @OA\Put(
     *     path="/api/v1/activities/{id}",
     *     summary="Mettre à jour une activité",
     *     tags={"Activities"},
     *     security={{"BearerAuth":{}}},
     *     @OA\Parameter(name="id", in="path", required=true, @OA\Schema(type="string")),
     *     @OA\RequestBody(required=true, @OA\JsonContent(ref="#/components/schemas/UpdateActivityRequest")),
     *     @OA\Response(response=200, description="Mise à jour",
     *         @OA\JsonContent(example={"message":"Activity updated"})
     *     )
     * )
     */
    public function update(UpdateActivityRequest $request, Activity $activity): JsonResponse
    {
        $activity->update($request->validated());

        return ApiService::response([
            'message' => 'Activity updated',
            'data' => [
                'id' => $activity->id,
                'type' => $activity->type,
                'subject' => $activity->subject,
                'due_at' => optional($activity->due_at)->toISOString(),
                'done_at' => optional($activity->done_at)->toISOString(),
                'related_type' => $activity->related_type,
                'related_id' => $activity->related_id,
                'notes' => $activity->notes,
            ],
        ]);
    }

    /**
     * @OA\Delete(
     *     path="/api/v1/activities/{id}",
     *     summary="Supprimer une activité",
     *     tags={"Activities"},
     *     security={{"BearerAuth":{}}},
     *     @OA\Parameter(name="id", in="path", required=true, @OA\Schema(type="string")),
     *     @OA\Response(response=204, description="Supprimée")
     * )
     */
    public function destroy(Activity $activity): \Illuminate\Http\Response
    {
        $activity->delete();
        return response()->noContent();
    }

    /**
     * @OA\Post(
     *     path="/api/v1/activities/{id}/complete",
     *     summary="Marquer l’activité comme complète",
     *     tags={"Activities"},
     *     security={{"BearerAuth":{}}},
     *     @OA\Parameter(name="id", in="path", required=true, @OA\Schema(type="string")),
     *     @OA\Response(response=200, description="Complétée", @OA\JsonContent(example={"message":"Activity completed"}))
     * )
     */
    public function complete(Activity $activity): JsonResponse
    {
        $this->authorize('update', $activity);
        $activity->update(['done_at' => now()]);
        return ApiService::response([
            'message' => 'Activity completed',
            'data' => [
                'id' => $activity->id,
                'type' => $activity->type,
                'subject' => $activity->subject,
                'due_at' => optional($activity->due_at)->toISOString(),
                'done_at' => optional($activity->done_at)->toISOString(),
                'related_type' => $activity->related_type,
                'related_id' => $activity->related_id,
                'notes' => $activity->notes,
            ],
        ]);
    }

    /**
     * @OA\Post(
     *     path="/api/v1/activities/{id}/uncomplete",
     *     summary="Marquer l’activité comme non complète",
     *     tags={"Activities"},
     *     security={{"BearerAuth":{}}},
     *     @OA\Parameter(name="id", in="path", required=true, @OA\Schema(type="string")),
     *     @OA\Response(response=200, description="Annulée", @OA\JsonContent(example={"message":"Activity uncompleted"}))
     * )
     */
    public function uncomplete(Activity $activity): JsonResponse
    {
        $this->authorize('update', $activity);
        $activity->update(['done_at' => null]);
        return ApiService::response([
            'message' => 'Activity uncompleted',
            'data' => [
                'id' => $activity->id,
                'type' => $activity->type,
                'subject' => $activity->subject,
                'due_at' => optional($activity->due_at)->toISOString(),
                'done_at' => optional($activity->done_at)->toISOString(),
                'related_type' => $activity->related_type,
                'related_id' => $activity->related_id,
                'notes' => $activity->notes,
            ],
        ]);
    }
}
