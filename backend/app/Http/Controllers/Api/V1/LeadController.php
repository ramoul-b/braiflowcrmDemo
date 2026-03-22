<?php

namespace App\Http\Controllers\Api\V1;

use App\Exceptions\ApiException;
use App\Http\Controllers\Controller;
use App\Http\Requests\StoreLeadRequest;
use App\Http\Requests\UpdateLeadRequest;
use App\Http\Resources\LeadResource;
use App\Models\Lead;
use App\Models\Contact;
use App\Models\Deal;
use App\Models\Stage;
use App\Models\AuditLog;
use App\Services\Api\ApiService;
use App\Services\Api\V1\LeadService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response as ResponseAlias;

/**
 * @OA\Tag(name="Leads", description="Gestion des leads")
 */
class LeadController extends Controller
{
    public function __construct(private readonly LeadService $service)
    {
        $this->authorizeResource(Lead::class, 'lead');
    }

    /**
     * @OA\Get(
     *     path="/api/v1/leads",
     *     summary="Lister les leads",
     *     tags={"Leads"},
     *     security={{"BearerAuth":{}}},
     *     @OA\Parameter(name="per_page", in="query", @OA\Schema(type="integer", default=15)),
     *     @OA\Parameter(name="sort", in="query", required=false, description="Multi champs (ex: -created_at,name)", @OA\Schema(type="string")),
     *     @OA\Parameter(name="status", in="query", required=false, @OA\Schema(type="string")),
     *     @OA\Parameter(name="owner_id", in="query", required=false, @OA\Schema(type="integer")),
     *     @OA\Parameter(name="team_id", in="query", required=false, @OA\Schema(type="string")),
     *     @OA\Parameter(name="all_teams", in="query", required=false, description="Voir toutes équipes (si permission)", @OA\Schema(type="boolean", default=false)),
     *     @OA\Parameter(name="q", in="query", required=false, description="Recherche sur nom/source", @OA\Schema(type="string")),
     *     @OA\Parameter(name="lang", in="query", required=false, description="Langue des messages (en|fr|it)", @OA\Schema(type="string", enum={"en","fr","it"})),
     *     @OA\Parameter(name="Accept-Language", in="header", required=false, description="Négociation de langue (ex: fr)", @OA\Schema(type="string", example="fr")),
     *     @OA\Response(response=200, description="Liste paginée de leads")
     * )
     */
    public function index(Request $request): JsonResponse
    {
        try {
            $perPage = (int) $request->query('per_page', 15);
            $perPage = max(1, min($perPage, 100));

            $leads = $this->service->paginate($perPage, [
                'sort' => $request->query('sort'),
                'status' => $request->query('status'),
                'owner_id' => $request->query('owner_id'),
                'team_id' => $request->query('team_id'),
                'q' => $request->query('q'),
                'all_teams' => $request->boolean('all_teams', false),
            ]);
            $payload = LeadResource::collection($leads)->response()->getData(true);

            return ApiService::response([
                'message' => __('messages.leads.retrieved'),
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
                'message' => __('messages.leads.unable_to_retrieve'),
            ], ResponseAlias::HTTP_INTERNAL_SERVER_ERROR);
        }
    }

    /**
     * @OA\Post(
     *     path="/api/v1/leads",
     *     summary="Créer un lead",
     *     tags={"Leads"},
     *     security={{"BearerAuth":{}}},
     *     @OA\RequestBody(required=true, @OA\JsonContent(ref="#/components/schemas/StoreLeadRequest")),
     *     @OA\Response(response=201, description="Lead créé"),
     *     @OA\Response(response=422, description="Validation échouée")
     * )
     */
    public function store(StoreLeadRequest $request): JsonResponse
    {
        try {
            $data = $request->validated();
            $data['status'] = $data['status'] ?? 'new';
            $data['currency'] = strtoupper($data['currency'] ?? 'EUR');

            $lead = LeadResource::make($this->service->create($data))
                ->response()
                ->getData(true);

            return ApiService::response([
                'message' => __('messages.leads.created'),
                'data' => $lead,
            ], ResponseAlias::HTTP_CREATED);
        } catch (ApiException $exception) {
            return ApiService::response([
                'message' => $exception->getMessage(),
                'errors' => $exception->context(),
            ], $exception->status());
        } catch (\Throwable $e) {
            report($e);

            return ApiService::response([
                'message' => __('messages.leads.unable_to_create'),
            ], ResponseAlias::HTTP_INTERNAL_SERVER_ERROR);
        }
    }

    /**
     * @OA\Get(
     *     path="/api/v1/leads/{id}",
     *     summary="Afficher un lead",
     *     tags={"Leads"},
     *     security={{"BearerAuth":{}}},
     *     @OA\Parameter(name="id", in="path", required=true, @OA\Schema(type="string")),
     *     @OA\Response(response=200, description="Lead retourné")
     * )
     */
    public function show(Lead $lead): JsonResponse
    {
        try {
            $resource = LeadResource::make($lead->load(['owner:id,name', 'team:id,name']))
                ->response()
                ->getData(true);

            return ApiService::response([
                'message' => __('messages.leads.retrieved'),
                'data' => $resource,
            ]);
        } catch (ApiException $exception) {
            return ApiService::response([
                'message' => $exception->getMessage(),
                'errors' => $exception->context(),
            ], $exception->status());
        } catch (\Throwable $e) {
            report($e);

            return ApiService::response([
                'message' => __('messages.leads.unable_to_retrieve'),
            ], ResponseAlias::HTTP_INTERNAL_SERVER_ERROR);
        }
    }

    /**
     * @OA\Put(
     *     path="/api/v1/leads/{id}",
     *     summary="Mettre à jour un lead",
     *     tags={"Leads"},
     *     security={{"BearerAuth":{}}},
     *     @OA\Parameter(name="id", in="path", required=true, @OA\Schema(type="string")),
     *     @OA\RequestBody(required=true, @OA\JsonContent(ref="#/components/schemas/UpdateLeadRequest")),
     *     @OA\Response(response=200, description="Lead mis à jour"),
     *     @OA\Response(response=422, description="Validation échouée")
     * )
     */
    public function update(UpdateLeadRequest $request, Lead $lead): JsonResponse
    {
        try {
            $data = $request->validated();
            if (isset($data['currency'])) {
                $data['currency'] = strtoupper($data['currency']);
            }

            $resource = LeadResource::make($this->service->update($lead, $data))
                ->response()
                ->getData(true);

            return ApiService::response([
                'message' => __('messages.leads.updated'),
                'data' => $resource,
            ]);
        } catch (ApiException $exception) {
            return ApiService::response([
                'message' => $exception->getMessage(),
                'errors' => $exception->context(),
            ], $exception->status());
        } catch (\Throwable $e) {
            report($e);

            return ApiService::response([
                'message' => __('messages.leads.unable_to_update'),
            ], ResponseAlias::HTTP_INTERNAL_SERVER_ERROR);
        }
    }

    /**
     * @OA\Delete(
     *     path="/api/v1/leads/{id}",
     *     summary="Supprimer un lead",
     *     tags={"Leads"},
     *     security={{"BearerAuth":{}}},
     *     @OA\Parameter(name="id", in="path", required=true, @OA\Schema(type="string")),
     *     @OA\Response(response=200, description="Lead supprimé")
     * )
     */
    public function destroy(Lead $lead): \Illuminate\Http\Response
    {
        try {
            $this->service->delete($lead);

            return response()->noContent();
        } catch (ApiException $exception) {
            return ApiService::response([
                'message' => $exception->getMessage(),
                'errors' => $exception->context(),
            ], $exception->status());
        } catch (\Throwable $e) {
            report($e);

            return ApiService::response([
                'message' => __('messages.leads.unable_to_delete'),
            ], ResponseAlias::HTTP_INTERNAL_SERVER_ERROR);
        }
    }

    /**
     * @OA\Post(
     *     path="/api/v1/leads/{id}/convert",
     *     summary="Convertir un lead en contact + deal (idempotent)",
     *     tags={"Leads"},
     *     security={{"BearerAuth":{}}},
     *     @OA\Parameter(name="id", in="path", required=true, @OA\Schema(type="string")),
     *     @OA\Response(
     *         response=200,
     *         description="Contact et Deal retournés",
     *         @OA\JsonContent(example={
     *           "message":"Lead converted",
     *           "data":{
     *             "contact": {"id":"01CON111...","first_name":"John","last_name":"Doe","email":"john@example.com","phone":"+33123456789"},
     *             "deal": {"id":"01DEA111...","name":"John Doe","amount":10000,"currency":"EUR"}
     *           }
     *         })
     *     )
     * )
     */
    public function convert(Request $request, Lead $lead): JsonResponse
    {
        $this->authorize('update', $lead);

        try {
            // Idempotent: if already converted, return existing
            if ($lead->converted_contact_id && $lead->converted_deal_id) {
                $contact = Contact::query()->find($lead->converted_contact_id);
                $deal = Deal::query()->find($lead->converted_deal_id);
                return ApiService::response([
                    'message' => 'Lead already converted',
                    'data' => [
                        'contact' => $contact ? [
                            'id' => $contact->id,
                            'first_name' => $contact->first_name,
                            'last_name' => $contact->last_name,
                            'email' => $contact->email,
                            'phone' => $contact->phone,
                        ] : null,
                        'deal' => $deal ? [
                            'id' => $deal->id,
                            'name' => $deal->name,
                            'amount' => (float) $deal->amount,
                            'currency' => $deal->currency,
                        ] : null,
                    ],
                ]);
            }

            $user = $request->user();

            // Try to dedupe by email/phone in custom_fields
            $email = $lead->custom_fields['email'] ?? null;
            $phone = $lead->custom_fields['phone'] ?? null;

            $contact = null;
            if ($email) {
                $contact = Contact::query()->where('email', $email)->first();
            }
            if (! $contact && $phone) {
                $contact = Contact::query()->where('phone', $phone)->first();
            }

            if (! $contact) {
                // Split name into first/last basic
                $parts = preg_split('/\s+/', (string) $lead->name, 2);
                $first = $parts[0] ?? 'Lead';
                $last = $parts[1] ?? 'Converted';
                $contact = Contact::query()->create([
                    'first_name' => $first,
                    'last_name' => $last,
                    'email' => $email,
                    'phone' => $phone,
                    'team_id' => $user->team_id,
                    'owner_id' => $user->id,
                ]);
            }

            // Create a deal in default pipeline/stage
            $pipeline = \App\Models\Pipeline::query()->where('account_id', $user->account_id)->first();
            $stage = $pipeline ? $pipeline->stages()->orderBy('position')->first() : null;
            if (! $pipeline || ! $stage) {
                return ApiService::response([
                    'message' => 'No pipeline/stage available for conversion',
                ], ResponseAlias::HTTP_CONFLICT);
            }

            $deal = Deal::query()->create([
                'name' => $lead->name,
                'amount' => $lead->amount ?? 0,
                'currency' => strtoupper($lead->currency ?? 'EUR'),
                'pipeline_id' => $pipeline->id,
                'stage_id' => $stage->id,
                'team_id' => $user->team_id,
                'owner_id' => $user->id,
                'company_id' => null,
                'contact_id' => $contact->id,
            ]);

            // mark lead as converted
            $lead->update([
                'status' => 'qualified',
                'converted_contact_id' => $contact->id,
                'converted_deal_id' => $deal->id,
                'converted_at' => now(),
            ]);

            AuditLog::create([
                'account_id' => $user->account_id,
                'team_id' => $user->team_id,
                'user_id' => $user->id,
                'action' => 'lead.converted',
                'subject_type' => Lead::class,
                'subject_id' => $lead->id,
                'properties' => [
                    'contact_id' => $contact->id,
                    'deal_id' => $deal->id,
                ],
            ]);

            return ApiService::response([
                'message' => 'Lead converted',
                'data' => [
                    'contact' => [
                        'id' => $contact->id,
                        'first_name' => $contact->first_name,
                        'last_name' => $contact->last_name,
                        'email' => $contact->email,
                        'phone' => $contact->phone,
                    ],
                    'deal' => [
                        'id' => $deal->id,
                        'name' => $deal->name,
                        'amount' => (float) $deal->amount,
                        'currency' => $deal->currency,
                    ],
                ],
            ]);
        } catch (\Throwable $e) {
            report($e);
            return ApiService::response([
                'message' => 'Unable to convert lead',
            ], ResponseAlias::HTTP_INTERNAL_SERVER_ERROR);
        }
    }
}
