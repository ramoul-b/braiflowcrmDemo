<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Resources\CompanyResource;
use App\Http\Resources\ContactResource;
use App\Http\Resources\LeadResource;
use App\Models\Company;
use App\Models\Contact;
use App\Models\Lead;
use App\Services\Api\ApiService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class SearchController extends Controller
{
    /**
     * @OA\Get(
     *     path="/api/v1/search",
     *     summary="Recherche globale minimal",
     *     tags={"Search"},
     *     security={{"BearerAuth":{}}},
     *     @OA\Parameter(name="q", in="query", required=true, @OA\Schema(type="string")),
     *     @OA\Parameter(name="types", in="query", required=false, description="Liste CSV: contacts,leads,companies", @OA\Schema(type="string", default="contacts,leads,companies")),
     *     @OA\Parameter(name="all_teams", in="query", required=false, description="Voir toutes équipes (si permission)", @OA\Schema(type="boolean", default=false)),
     *     @OA\Parameter(name="limit", in="query", required=false, @OA\Schema(type="integer", default=5, minimum=1, maximum=50)),
     *     @OA\Parameter(name="lang", in="query", required=false, description="Langue des messages (en|fr|it)", @OA\Schema(type="string", enum={"en","fr","it"})),
     *     @OA\Parameter(name="Accept-Language", in="header", required=false, description="Négociation de langue (ex: fr)", @OA\Schema(type="string", example="fr")),
     *     @OA\Response(response=200, description="Résultats par type")
     * )
     */
    public function __invoke(Request $request): JsonResponse
    {
        $q = (string) $request->query('q', '');
        $limit = max(1, min((int) $request->query('limit', 5), 50));
        $types = array_filter(array_map('trim', explode(',', (string) $request->query('types', 'contacts,leads,companies'))));

        $user = Auth::user();
        $allTeams = $request->boolean('all_teams', false);
        $results = [
            'contacts' => [],
            'leads' => [],
            'companies' => [],
            'deals' => [],
        ];

        if ($q === '') {
            return ApiService::response([
                'message' => __('messages.search.query_required'),
                'errors' => ['q' => [__('messages.search.query_required')]],
            ], 422);
        }

        if (config('meilisearch.enabled')) {
            // Try Meilisearch for all requested types; fallback is handled below if needed
            try {
                $ms = app(\App\Services\Search\MeiliSearchService::class);
                $limit = max(1, min((int) $request->query('limit', 5), 50));
                $user = Auth::user();
                $filters = [];
                $accountId = (string) ($user?->account_id ?? '');
                // Always restrict to current account
                $base = $accountId !== '' ? 'account_id = "'.$accountId.'"' : '';
                if ($user && ! ($request->boolean('all_teams', false) && $user->can('contacts.view_all'))) {
                    $filters['contacts'] = trim($base.($base ? ' AND ' : '').'team_id = "'.$user->team_id.'"');
                } else {
                    $filters['contacts'] = $base;
                }
                if ($user && ! ($request->boolean('all_teams', false) && $user->can('leads.view_all'))) {
                    $filters['leads'] = trim($base.($base ? ' AND ' : '').'team_id = "'.$user->team_id.'"');
                } else {
                    $filters['leads'] = $base;
                }
                // Companies are account-scoped only; no team filter by défaut
                $filters['companies'] = $base;
                if ($user && ! ($request->boolean('all_teams', false) && $user->can('deals.view_all'))) {
                    $filters['deals'] = trim($base.($base ? ' AND ' : '').'team_id = "'.$user->team_id.'"');
                } else {
                    $filters['deals'] = $base;
                }

                foreach ($types as $t) {
                    if (! in_array($t, ['contacts','leads','companies','deals'], true)) continue;
                    // Use global per-type indexes and filter by account/team
                    $index = $t;
                    $opts = ['limit' => $limit];
                    if (! empty($filters[$t])) { $opts['filter'] = $filters[$t]; }
                    $res = $ms->search($index, $q, $opts);
                    $hits = (array) ($res['hits'] ?? []);
                    if ($t === 'deals') {
                        $results['deals'] = array_map(fn ($h) => [
                            'id' => $h['id'] ?? null,
                            'name' => $h['name'] ?? null,
                            'amount' => (float) ($h['amount'] ?? 0),
                            'currency' => $h['currency'] ?? 'EUR',
                        ], $hits);
                    } elseif ($t === 'contacts') {
                        $results['contacts'] = array_map(fn ($h) => [
                            'id' => $h['id'] ?? null,
                            'first_name' => $h['first_name'] ?? null,
                            'last_name' => $h['last_name'] ?? null,
                            'email' => $h['email'] ?? null,
                            'phone' => $h['phone'] ?? null,
                        ], $hits);
                    } elseif ($t === 'leads') {
                        $results['leads'] = array_map(fn ($h) => [
                            'id' => $h['id'] ?? null,
                            'name' => $h['name'] ?? null,
                            'status' => $h['status'] ?? null,
                        ], $hits);
                    } elseif ($t === 'companies') {
                        $results['companies'] = array_map(fn ($h) => [
                            'id' => $h['id'] ?? null,
                            'name' => $h['name'] ?? null,
                            'domain' => $h['domain'] ?? null,
                        ], $hits);
                    }
                }
            } catch (\Throwable $e) {
                // fallback silently (log for observability)
                report($e);
            }
        }

        if (in_array('contacts', $types, true) && empty($results['contacts'])) {
            $contacts = Contact::query();
            if ($user && ! ($allTeams && $user->can('contacts.view_all'))) {
                $contacts->where('team_id', $user->team_id);
            }
            $contacts->where(function ($sub) use ($q) {
                $sub->where('first_name', 'like', "%{$q}%")
                    ->orWhere('last_name', 'like', "%{$q}%")
                    ->orWhere('email', 'like', "%{$q}%")
                    ->orWhere('phone', 'like', "%{$q}%");
            })->latest()->limit($limit);
            $results['contacts'] = ContactResource::collection($contacts->get())->resolve();
        }

        if (in_array('leads', $types, true) && empty($results['leads'])) {
            $leads = Lead::query();
            if ($user && ! ($allTeams && $user->can('leads.view_all'))) {
                $leads->where('team_id', $user->team_id);
            }
            $leads->where(function ($sub) use ($q) {
                $sub->where('name', 'like', "%{$q}%")
                    ->orWhere('source', 'like', "%{$q}%");
            })->latest()->limit($limit);
            $results['leads'] = LeadResource::collection($leads->get())->resolve();
        }

        if (in_array('companies', $types, true) && empty($results['companies'])) {
            $companies = Company::query();
            $companies->where(function ($sub) use ($q) {
                $sub->where('name', 'like', "%{$q}%")
                    ->orWhere('domain', 'like', "%{$q}%")
                    ->orWhere('website', 'like', "%{$q}%");
            })->latest()->limit($limit);
            $results['companies'] = CompanyResource::collection($companies->get())->resolve();
        }

        if (in_array('deals', $types, true) && empty($results['deals'])) {
            $deals = \App\Models\Deal::query();
            if ($user && ! ($allTeams && $user->can('deals.view_all'))) {
                $deals->where('team_id', $user->team_id);
            }
            $deals->where(function ($sub) use ($q) {
                $sub->where('name', 'like', "%{$q}%");
            })->latest()->limit($limit);
            $results['deals'] = \App\Http\Resources\DealResource::collection($deals->with(['owner:id,name','team:id,name'])->get())->resolve();
        }

        return ApiService::response([
            'message' => __('messages.search.results'),
            'data' => $results,
        ]);
    }
}
