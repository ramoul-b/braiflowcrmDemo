<?php

namespace App\Http\Controllers\Api\V1;

use App\Exceptions\ApiException;
use App\Http\Controllers\Controller;
use App\Http\Requests\StoreCompanyRequest;
use App\Http\Requests\UpdateCompanyRequest;
use App\Http\Resources\CompanyResource;
use App\Models\Company;
use App\Services\Api\V1\CompanyService;
use App\Models\Contact;
use App\Services\Api\ApiService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response as ResponseAlias;

/**
 * @OA\Tag(name="Companies", description="Gestion des entreprises")
 */
class CompanyController extends Controller
{
    public function __construct(private readonly CompanyService $service)
    {
        $this->authorizeResource(Company::class, 'company');
    }

    /**
     * @OA\Get(
     *     path="/api/v1/companies",
     *     summary="Lister les companies",
     *     tags={"Companies"},
     *     security={{"BearerAuth":{}}},
     *     @OA\Parameter(name="per_page", in="query", @OA\Schema(type="integer", default=15)),
     *     @OA\Parameter(name="sort", in="query", required=false, description="Multi champs (ex: -created_at,name)", @OA\Schema(type="string")),
     *     @OA\Parameter(name="q", in="query", required=false, description="Recherche sur nom/domaine/website", @OA\Schema(type="string")),
     *     @OA\Parameter(name="owner_id", in="query", required=false, @OA\Schema(type="integer")),
     *     @OA\Parameter(name="team_id", in="query", required=false, @OA\Schema(type="string")),
     *     @OA\Parameter(name="all_teams", in="query", required=false, description="Voir toutes équipes (si permission)", @OA\Schema(type="boolean", default=false)),
     *     @OA\Parameter(name="lang", in="query", required=false, description="Langue des messages (en|fr|it)", @OA\Schema(type="string", enum={"en","fr","it"})),
     *     @OA\Parameter(name="Accept-Language", in="header", required=false, description="Négociation de langue (ex: fr)", @OA\Schema(type="string", example="fr")),
     *     @OA\Response(response=200, description="Liste paginée de companies")
     * )
     */
    public function index(Request $request): JsonResponse
    {
        try {
            $perPage = (int) $request->query('per_page', 15);
            $perPage = max(1, min($perPage, 100));

            $query = Company::query();

            if ($q = $request->query('q')) {
                $query->where(function ($sub) use ($q) {
                    $sub->where('name', 'like', "%{$q}%")
                        ->orWhere('domain', 'like', "%{$q}%")
                        ->orWhere('website', 'like', "%{$q}%");
                });
            }

            // Filters
            $user = auth()->user();
            $allTeams = $request->boolean('all_teams', false);
            if ($user && ! $request->filled('team_id') && ! ($allTeams && $user->can('companies.view_all'))) {
                $query->where('team_id', $user->team_id);
            }

            if ($ownerId = $request->query('owner_id')) {
                $query->where('owner_id', $ownerId);
            }
            if ($teamId = $request->query('team_id')) {
                $query->where('team_id', $teamId);
            }

            $appliedSort = false;
            $allowedSorts = ['created_at', 'name', 'domain'];
            if ($sort = $request->query('sort')) {
                foreach (array_filter(array_map('trim', explode(',', $sort))) as $field) {
                    $direction = 'asc';
                    if (str_starts_with($field, '-')) {
                        $direction = 'desc';
                        $field = substr($field, 1);
                    }
                    if (in_array($field, $allowedSorts, true)) {
                        $query->orderBy($field, $direction);
                        $appliedSort = true;
                    }
                }
            }
            if (! $appliedSort) {
                $query->latest();
            }

            $companies = $query->paginate($perPage);
            $payload = CompanyResource::collection($companies)->response()->getData(true);

            return ApiService::response([
                'message' => __('messages.companies.retrieved'),
                'data' => $payload,
            ]);
        } catch (ApiException $exception) {
            return ApiService::response([
                'message' => $exception->getMessage(),
                'errors' => $exception->context(),
            ], $exception->status());
        } catch (\Throwable $e) {
            report($e);

            return ApiService::response([
                'message' => __('messages.companies.unable_to_retrieve'),
            ], ResponseAlias::HTTP_INTERNAL_SERVER_ERROR);
        }
    }

    /**
     * @OA\Post(
     *     path="/api/v1/companies",
     *     summary="Créer une company",
     *     tags={"Companies"},
     *     security={{"BearerAuth":{}}},
     *     @OA\RequestBody(required=true, @OA\JsonContent(ref="#/components/schemas/StoreCompanyRequest")),
     *     @OA\Response(response=201, description="Company créée"),
     *     @OA\Response(response=409, description="Conflit: doublon de domaine")
     * )
     */
    public function store(StoreCompanyRequest $request): JsonResponse
    {
        try {
            $company = $this->service->create($request->validated());

            return ApiService::response([
                'message' => __('messages.companies.created'),
                'data' => CompanyResource::make($company)->resolve(),
            ], ResponseAlias::HTTP_CREATED);
        } catch (ApiException $exception) {
            return ApiService::response([
                'message' => $exception->getMessage(),
                'errors' => $exception->context(),
            ], $exception->status());
        }
    }

    /**
     * @OA\Get(
     *     path="/api/v1/companies/{id}",
     *     summary="Afficher une company",
     *     tags={"Companies"},
     *     security={{"BearerAuth":{}}},
     *     @OA\Parameter(name="id", in="path", required=true, @OA\Schema(type="string")),
     *     @OA\Response(response=200, description="Company retournée")
     * )
     */
    public function show(Company $company): JsonResponse
    {
        return ApiService::response([
            'message' => __('messages.companies.retrieved'),
            'data' => CompanyResource::make($company)->resolve(),
        ]);
    }

    /**
     * @OA\Put(
     *     path="/api/v1/companies/{id}",
     *     summary="Mettre à jour une company",
     *     tags={"Companies"},
     *     security={{"BearerAuth":{}}},
     *     @OA\Parameter(name="id", in="path", required=true, @OA\Schema(type="string")),
     *     @OA\RequestBody(required=true, @OA\JsonContent(ref="#/components/schemas/UpdateCompanyRequest")),
     *     @OA\Response(response=200, description="Company mise à jour"),
     *     @OA\Response(response=409, description="Conflit: doublon de domaine")
     * )
     */
    public function update(UpdateCompanyRequest $request, Company $company): JsonResponse
    {
        try {
            $updated = $this->service->update($company, $request->validated());

            return ApiService::response([
                'message' => __('messages.companies.updated'),
                'data' => CompanyResource::make($updated)->resolve(),
            ]);
        } catch (ApiException $exception) {
            return ApiService::response([
                'message' => $exception->getMessage(),
                'errors' => $exception->context(),
            ], $exception->status());
        }
    }

    /**
     * @OA\Delete(
     *     path="/api/v1/companies/{id}",
     *     summary="Supprimer une company",
     *     tags={"Companies"},
     *     security={{"BearerAuth":{}}},
     *     @OA\Parameter(name="id", in="path", required=true, @OA\Schema(type="string")),
     *     @OA\Response(response=204, description="Company supprimée")
     * )
     */
    public function destroy(Company $company): \Illuminate\Http\Response
    {
        $company->delete();

        return response()->noContent();
    }

    /** Link a contact to a company. */
    public function linkContact(Company $company, Contact $contact): JsonResponse
    {
        $this->authorize('update', $company);
        $company->contacts()->syncWithoutDetaching([$contact->getKey()]);

        return ApiService::response([
            'message' => __('messages.companies.contact_linked'),
        ]);
    }

    /** Unlink a contact from a company. */
    public function unlinkContact(Company $company, Contact $contact): JsonResponse
    {
        $this->authorize('update', $company);
        $company->contacts()->detach($contact->getKey());

        return ApiService::response([
            'message' => __('messages.companies.contact_unlinked'),
        ]);
    }
}
