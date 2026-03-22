<?php

namespace App\Http\Controllers\Api\V1;

use App\Exceptions\ApiException;
use App\Http\Controllers\Controller;
use App\Http\Requests\StoreContactRequest;
use App\Http\Requests\UpdateContactRequest;
use App\Http\Resources\ContactResource;
use App\Models\Contact;
use App\Services\Api\ApiService;
use App\Services\Api\V1\ContactService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Symfony\Component\HttpFoundation\Response as ResponseAlias;

/**
 * @OA\Tag(name="Contacts", description="Gestion des contacts")
 */
class ContactController extends Controller
{
    public function __construct(private readonly ContactService $service)
    {
        $this->authorizeResource(Contact::class, 'contact');
    }

    /**
     * @OA\Post(
     *     path="/api/v1/contacts/import",
     *     summary="Importer des contacts via CSV",
     *     tags={"Contacts"},
     *     security={{"BearerAuth":{}}},
     *     @OA\RequestBody(required=true,
     *         @OA\MediaType(mediaType="multipart/form-data",
     *             @OA\Schema(
     *                 required={"file"},
     *                 @OA\Property(property="file", type="string", format="binary", description="CSV avec entêtes: first_name,last_name,email,phone,company_id (optionnels: owner_id,team_id)")
     *             )
     *         )
     *     ),
     *     @OA\Response(response=200, description="Résumé d'import")
     * )
     */
    public function import(Request $request): JsonResponse
    {
        $request->validate([
            'file' => ['required', 'file', 'mimes:csv,txt', 'max:2048'],
        ]);

        $user = Auth::user();
        $accountId = $user?->account_id;

        $file = $request->file('file');
        $path = $file->getRealPath();

        if (! $path || ! is_readable($path)) {
            return ApiService::response([
                'message' => __('messages.contacts.unable_to_create'),
            ], ResponseAlias::HTTP_BAD_REQUEST);
        }

        $handle = fopen($path, 'r');
        if (! $handle) {
            return ApiService::response([
                'message' => __('messages.contacts.unable_to_create'),
            ], ResponseAlias::HTTP_BAD_REQUEST);
        }

        $header = null;
        $created = 0;
        $skipped = 0;
        $errors = [];

        DB::beginTransaction();
        try {
            while (($row = fgetcsv($handle, 0, ',')) !== false) {
                if ($header === null) {
                    $header = array_map(static fn ($h) => strtolower(trim($h)), $row);
                    continue;
                }

                $data = array_combine($header, $row);
                if ($data === false) { $skipped++; continue; }

                $payload = [
                    'account_id' => $accountId,
                    'team_id' => $data['team_id'] ?? ($user?->team_id),
                    'owner_id' => isset($data['owner_id']) && $data['owner_id'] !== '' ? (int) $data['owner_id'] : ($user?->id),
                    'first_name' => (string) ($data['first_name'] ?? ''),
                    'last_name' => (string) ($data['last_name'] ?? ''),
                    'email' => (string) ($data['email'] ?? ''),
                    'phone' => (string) ($data['phone'] ?? ''),
                    'company_id' => $data['company_id'] ?? null,
                ];

                // Skip empty lines (no minimal identity)
                if (($payload['first_name'] === '' && $payload['last_name'] === '') && $payload['email'] === '' && $payload['phone'] === '') {
                    $skipped++; continue;
                }

                try {
                    $this->service->create($payload);
                    $created++;
                } catch (\Throwable $e) {
                    $skipped++;
                    $errors[] = $e->getMessage();
                }
            }
            DB::commit();
        } finally {
            fclose($handle);
        }

        return ApiService::response([
            'message' => __('messages.contacts.created'),
            'data' => [
                'created' => $created,
                'skipped' => $skipped,
                'errors' => array_slice($errors, 0, 10),
            ],
        ]);
    }

    /**
     * Export contacts as CSV with current filters.
     */
    public function export(Request $request): \Symfony\Component\HttpFoundation\StreamedResponse
    {
        $user = Auth::user();
        $this->authorize('viewAny', Contact::class);

        $delimiter = ',';

        $query = Contact::query()
            ->with(['owner:id,name', 'team:id,name'])
            ->where('account_id', $user->account_id);

        // Default team scoping (unless user can view all)
        $allTeams = $request->boolean('all_teams', false);
        if (! $request->filled('team_id') && ! ($allTeams && $user->can('contacts.view_all'))) {
            $query->where('team_id', $user->team_id);
        }

        if ($ownerId = $request->query('owner_id')) {
            $query->where('owner_id', $ownerId);
        }
        if ($teamId = $request->query('team_id')) {
            $query->where('team_id', $teamId);
        }
        if ($q = $request->query('q')) {
            $query->where(function ($sub) use ($q) {
                $sub->where('first_name', 'like', "%{$q}%")
                    ->orWhere('last_name', 'like', "%{$q}%")
                    ->orWhere('email', 'like', "%{$q}%")
                    ->orWhere('phone', 'like', "%{$q}%");
            });
        }

        // Sorting
        $appliedSort = false;
        $allowedSorts = ['created_at', 'last_name', 'owner_id', 'team_id', 'first_name', 'email', 'phone'];
        if ($sort = $request->query('sort')) {
            foreach (array_filter(array_map('trim', explode(',', (string) $sort))) as $field) {
                $direction = 'asc';
                if (str_starts_with($field, '-')) { $direction = 'desc'; $field = substr($field, 1); }
                if (in_array($field, $allowedSorts, true)) { $query->orderBy($field, $direction); $appliedSort = true; }
            }
        }
        if (! $appliedSort) { $query->latest(); }

        $filename = 'contacts-'.now()->format('Ymd-His').'.csv';

        return response()->streamDownload(function () use ($query, $delimiter): void {
            $out = fopen('php://output', 'w');
            // Header
            fputcsv($out, ['ID','First name','Last name','Email','Phone','Owner','Team','Created at'], $delimiter);
            // Stream in chunks
            $query->clone()->orderBy('id')->chunk(500, function ($rows) use ($out, $delimiter): void {
                foreach ($rows as $c) {
                    fputcsv($out, [
                        $c->id,
                        $c->first_name,
                        $c->last_name,
                        $c->email,
                        $c->phone,
                        optional($c->owner)->name,
                        optional($c->team)->name,
                        optional($c->created_at)?->toDateTimeString(),
                    ], $delimiter);
                }
            });
            fclose($out);
        }, $filename, [
            'Content-Type' => 'text/csv; charset=utf-8',
        ]);
    }

    /**
     * @OA\Get(
     *     path="/api/v1/contacts",
     *     summary="Lister les contacts",
     *     tags={"Contacts"},
     *     security={{"BearerAuth":{}}},
     *     @OA\Parameter(name="per_page", in="query", required=false, description="Pagination", @OA\Schema(type="integer", default=15)),
     *     @OA\Parameter(name="sort", in="query", required=false, description="Multi champs (ex: -created_at,last_name)", @OA\Schema(type="string")),
     *     @OA\Parameter(name="owner_id", in="query", required=false, @OA\Schema(type="integer")),
     *     @OA\Parameter(name="team_id", in="query", required=false, @OA\Schema(type="string")),
     *     @OA\Parameter(name="all_teams", in="query", required=false, description="Voir toutes équipes (si permission)", @OA\Schema(type="boolean", default=false)),
     *     @OA\Parameter(name="q", in="query", required=false, description="Recherche sur nom/email/téléphone", @OA\Schema(type="string")),
     *     @OA\Parameter(name="lang", in="query", required=false, description="Langue des messages (en|fr|it)", @OA\Schema(type="string", enum={"en","fr","it"})),
     *     @OA\Parameter(name="Accept-Language", in="header", required=false, description="Négociation de langue (ex: fr)", @OA\Schema(type="string", example="fr")),
     *     @OA\Response(response=200, description="Liste paginée de contacts")
     * )
     */
    public function index(Request $request): JsonResponse
    {
        try {
            $perPage = (int) $request->query('per_page', 15);
            $perPage = max(1, min($perPage, 100));

            $contacts = $this->service->paginate($perPage, [
                'sort' => $request->query('sort'),
                'owner_id' => $request->query('owner_id'),
                'team_id' => $request->query('team_id'),
                'q' => $request->query('q'),
                'all_teams' => $request->boolean('all_teams', false),
            ]);
            $payload = ContactResource::collection($contacts)->response()->getData(true);

            return ApiService::response([
                'message' => __('messages.contacts.retrieved'),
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
                'message' => __('messages.contacts.unable_to_retrieve'),
            ], ResponseAlias::HTTP_INTERNAL_SERVER_ERROR);
        }
    }

    /**
     * @OA\Post(
     *     path="/api/v1/contacts",
     *     summary="Créer un contact",
     *     tags={"Contacts"},
     *     security={{"BearerAuth":{}}},
     *     @OA\RequestBody(required=true, @OA\JsonContent(ref="#/components/schemas/StoreContactRequest")),
     *     @OA\Response(response=201, description="Contact créé"),
     *     @OA\Response(response=409, description="Conflit: doublon détecté"),
     *     @OA\Response(response=422, description="Validation échouée")
     * )
     */
    public function store(StoreContactRequest $request): JsonResponse
    {
        try {
            $contact = ContactResource::make($this->service->create($request->validated()))
                ->response()
                ->getData(true);

            return ApiService::response([
                'message' => __('messages.contacts.created'),
                'data' => $contact,
            ], ResponseAlias::HTTP_CREATED);
        } catch (ApiException $exception) {
            return ApiService::response([
                'message' => $exception->getMessage(),
                'errors' => $exception->context(),
            ], $exception->status());
        } catch (\Throwable $e) {
            report($e);

            return ApiService::response([
                'message' => __('messages.contacts.unable_to_create'),
            ], ResponseAlias::HTTP_INTERNAL_SERVER_ERROR);
        }
    }

    /**
     * @OA\Get(
     *     path="/api/v1/contacts/{id}",
     *     summary="Afficher un contact",
     *     tags={"Contacts"},
     *     security={{"BearerAuth":{}}},
     *     @OA\Parameter(name="id", in="path", required=true, @OA\Schema(type="string")),
     *     @OA\Response(response=200, description="Contact retourné"),
     *     @OA\Response(response=404, description="Contact non trouvé")
     * )
     */
    public function show(Contact $contact): JsonResponse
    {
        try {
            $resource = ContactResource::make($contact->load(['owner:id,name', 'team:id,name']))
                ->response()
                ->getData(true);

            return ApiService::response([
                'message' => __('messages.contacts.retrieved'),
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
                'message' => __('messages.contacts.unable_to_retrieve'),
            ], ResponseAlias::HTTP_INTERNAL_SERVER_ERROR);
        }
    }

    /**
     * @OA\Put(
     *     path="/api/v1/contacts/{id}",
     *     summary="Mettre à jour un contact",
     *     tags={"Contacts"},
     *     security={{"BearerAuth":{}}},
     *     @OA\Parameter(name="id", in="path", required=true, @OA\Schema(type="string")),
     *     @OA\RequestBody(required=true, @OA\JsonContent(ref="#/components/schemas/UpdateContactRequest")),
     *     @OA\Response(response=200, description="Contact mis à jour"),
     *     @OA\Response(response=409, description="Conflit: doublon détecté"),
     *     @OA\Response(response=404, description="Contact non trouvé")
     * )
     */
    public function update(UpdateContactRequest $request, Contact $contact): JsonResponse
    {
        try {
            $resource = ContactResource::make($this->service->update($contact, $request->validated()))
                ->response()
                ->getData(true);

            return ApiService::response([
                'message' => __('messages.contacts.updated'),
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
                'message' => __('messages.contacts.unable_to_update'),
            ], ResponseAlias::HTTP_INTERNAL_SERVER_ERROR);
        }
    }

    /**
     * @OA\Delete(
     *     path="/api/v1/contacts/{id}",
     *     summary="Supprimer un contact",
     *     tags={"Contacts"},
     *     security={{"BearerAuth":{}}},
     *     @OA\Parameter(name="id", in="path", required=true, @OA\Schema(type="string")),
     *     @OA\Response(response=204, description="Contact supprimé"),
     *     @OA\Response(response=404, description="Contact non trouvé")
     * )
     */
    public function destroy(Contact $contact): \Illuminate\Http\Response
    {
        try {
            $this->service->delete($contact);

            return response()->noContent();
        } catch (ApiException $exception) {
            return ApiService::response([
                'message' => $exception->getMessage(),
                'errors' => $exception->context(),
            ], $exception->status());
        } catch (\Throwable $e) {
            report($e);

            return ApiService::response([
                'message' => __('messages.contacts.unable_to_delete'),
            ], ResponseAlias::HTTP_INTERNAL_SERVER_ERROR);
        }
    }
}
