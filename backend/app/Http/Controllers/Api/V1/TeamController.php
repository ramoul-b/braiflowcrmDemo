<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\Team;
use App\Models\User;
use App\Services\Api\ApiService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response as ResponseAlias;

/**
 * @OA\Tag(name="Teams", description="Gestion des équipes (compte courant)")
 */
class TeamController extends Controller
{
    /**
     * @OA\Get(
     *     path="/api/v1/teams",
     *     summary="Lister les équipes du compte",
     *     description="Nécessite la permission teams.manage. Supporte i18n via ?lang=fr ou l'en-tête Accept-Language.",
     *     tags={"Teams"},
     *     security={{"BearerAuth":{}}},
     *     @OA\Parameter(name="per_page", in="query", required=false, @OA\Schema(type="integer", default=50)),
     *     @OA\Parameter(name="lang", in="query", required=false, description="Langue des messages (en|fr|it)", @OA\Schema(type="string", enum={"en","fr","it"})),
     *     @OA\Parameter(name="Accept-Language", in="header", required=false, description="Négociation de langue (ex: fr)", @OA\Schema(type="string", example="fr")),
     *     @OA\Response(response=200, description="Liste des équipes"),
     *     @OA\Response(response=403, description="Interdit"),
     *     @OA\Response(response=401, description="Non authentifié")
     * )
     */
    public function index(Request $request): JsonResponse
    {
        $this->authorize('viewAny', Team::class);

        $perPage = max(1, min((int) $request->query('per_page', 50), 100));

        $teams = Team::query()
            ->where('account_id', $request->user()->account_id)
            ->orderBy('name')
            ->paginate($perPage);

        $payload = [
            'data' => $teams->through(fn ($t) => [
                'id' => $t->id,
                'name' => $t->name,
                'is_default' => (bool) $t->is_default,
            ])->items(),
            'meta' => [
                'current_page' => $teams->currentPage(),
                'per_page' => $teams->perPage(),
                'total' => $teams->total(),
            ],
        ];

        return ApiService::response([
            'message' => __('messages.teams.retrieved'),
            'data' => $payload,
        ]);
    }

    /**
     * @OA\Post(
     *     path="/api/v1/teams",
     *     summary="Créer une équipe",
     *     tags={"Teams"},
     *     security={{"BearerAuth":{}}},
     *     @OA\RequestBody(required=true, @OA\JsonContent(
     *         required={"name"},
     *         @OA\Property(property="name", type="string", maxLength=120),
     *         @OA\Property(property="is_default", type="boolean")
     *     )),
     *     @OA\Response(response=201, description="Équipe créée")
     * )
     */
    public function store(Request $request): JsonResponse
    {
        $this->authorize('create', Team::class);

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'is_default' => ['sometimes', 'boolean'],
        ]);

        $validated['account_id'] = $request->user()->account_id;
        $team = Team::create($validated);

        if (! empty($validated['is_default'])) {
            Team::query()
                ->where('account_id', $request->user()->account_id)
                ->whereKeyNot($team->id)
                ->update(['is_default' => false]);
        }

        return ApiService::response([
            'message' => __('messages.teams.created'),
            'data' => [
                'id' => $team->id,
                'name' => $team->name,
                'is_default' => (bool) $team->is_default,
            ],
        ], ResponseAlias::HTTP_CREATED);
    }

    /**
     * @OA\Get(
     *     path="/api/v1/teams/{id}",
     *     summary="Afficher une équipe",
     *     tags={"Teams"},
     *     security={{"BearerAuth":{}}},
     *     @OA\Parameter(name="id", in="path", required=true, @OA\Schema(type="string")),
     *     @OA\Response(response=200, description="Équipe"),
     *     @OA\Response(response=404, description="Non trouvée")
     * )
     */
    public function show(Team $team): JsonResponse
    {
        $this->authorize('view', $team);

        return ApiService::response([
            'message' => __('messages.team.retrieved'),
            'data' => [
                'id' => $team->id,
                'name' => $team->name,
                'is_default' => (bool) $team->is_default,
            ],
        ]);
    }

    /**
     * @OA\Put(
     *     path="/api/v1/teams/{id}",
     *     summary="Mettre à jour une équipe",
     *     tags={"Teams"},
     *     security={{"BearerAuth":{}}},
     *     @OA\Parameter(name="id", in="path", required=true, @OA\Schema(type="string")),
     *     @OA\RequestBody(required=true, @OA\JsonContent(
     *         @OA\Property(property="name", type="string", maxLength=120),
     *         @OA\Property(property="is_default", type="boolean")
     *     )),
     *     @OA\Response(response=200, description="Équipe mise à jour")
     * )
     */
    public function update(Request $request, Team $team): JsonResponse
    {
        $this->authorize('update', $team);

        $validated = $request->validate([
            'name' => ['sometimes', 'required', 'string', 'max:120'],
            'is_default' => ['sometimes', 'boolean'],
        ]);

        $team->update($validated);

        if (array_key_exists('is_default', $validated) && $validated['is_default']) {
            Team::query()
                ->where('account_id', $request->user()->account_id)
                ->whereKeyNot($team->id)
                ->update(['is_default' => false]);
        }

        return ApiService::response([
            'message' => __('messages.teams.updated'),
            'data' => [
                'id' => $team->id,
                'name' => $team->name,
                'is_default' => (bool) $team->is_default,
            ],
        ]);
    }

    /**
     * @OA\Delete(
     *     path="/api/v1/teams/{id}",
     *     summary="Supprimer une équipe",
     *     description="Refus si l’équipe est par défaut.",
     *     tags={"Teams"},
     *     security={{"BearerAuth":{}}},
     *     @OA\Parameter(name="id", in="path", required=true, @OA\Schema(type="string")),
     *     @OA\Response(response=204, description="Équipe supprimée"),
     *     @OA\Response(response=409, description="Conflit")
     * )
     */
    public function destroy(Team $team): \Illuminate\Http\Response
    {
        $this->authorize('delete', $team);

        if ($team->is_default) {
            return response()->noContent(ResponseAlias::HTTP_CONFLICT);
        }

        $team->delete();
        return response()->noContent();
    }

    /**
     * @OA\Post(
     *     path="/api/v1/teams/{id}/members",
     *     summary="Affecter un utilisateur à l’équipe",
     *     tags={"Teams"},
     *     security={{"BearerAuth":{}}},
     *     @OA\Parameter(name="id", in="path", required=true, @OA\Schema(type="string")),
     *     @OA\RequestBody(required=true, @OA\JsonContent(
     *         required={"user_id"},
     *         @OA\Property(property="user_id", type="integer")
     *     )),
     *     @OA\Response(response=200, description="Membre affecté")
     * )
     */
    public function addMember(Request $request, Team $team): JsonResponse
    {
        $this->authorize('update', $team);

        $data = $request->validate([
            'user_id' => ['required', 'integer', 'exists:users,id'],
        ]);

        $user = User::query()->whereKey($data['user_id'])->firstOrFail();
        if ($user->account_id !== $request->user()->account_id) {
            return ApiService::response([
                'message' => __('messages.validation.invalid_user'),
            ], ResponseAlias::HTTP_UNPROCESSABLE_ENTITY);
        }

        $user->update(['team_id' => $team->id]);

        return ApiService::response([
            'message' => __('messages.teams.member_moved'),
        ]);
    }

    /**
     * List members of a team (same account scope).
     */
    public function members(Request $request, Team $team): JsonResponse
    {
        $this->authorize('view', $team);

        $users = User::query()
            ->where('account_id', $request->user()->account_id)
            ->where('team_id', $team->id)
            ->orderBy('name')
            ->get(['id','name','email','team_id']);

        return ApiService::response([
            'message' => __('messages.teams.members_listed'),
            'data' => $users->map(fn ($u) => [
                'id' => $u->id,
                'name' => $u->name,
                'email' => $u->email,
                'team_id' => $u->team_id,
            ])->values()->all(),
        ]);
    }

    /**
     * Remove a user from the team (sets team_id to null).
     */
    public function removeMember(Request $request, Team $team, User $user): \Illuminate\Http\Response
    {
        $this->authorize('update', $team);

        if ($user->account_id !== $request->user()->account_id || $user->team_id !== $team->id) {
            return response()->noContent(ResponseAlias::HTTP_NOT_FOUND);
        }

        $user->update(['team_id' => null]);

        return response()->noContent();
    }
}
