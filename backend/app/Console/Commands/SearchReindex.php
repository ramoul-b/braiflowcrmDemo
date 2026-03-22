<?php

namespace App\Console\Commands;

use App\Models\Company;
use App\Models\Contact;
use App\Models\Deal;
use App\Models\Lead;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Http;

class SearchReindex extends Command
{
    protected $signature = 'search:reindex {--index=* : contacts|leads|companies|deals} {--chunk=500} {--host=} {--key=}';
    protected $description = 'Reindex entities into Meilisearch (contacts, leads, companies, deals)';

    public function handle(): int
    {
        if (! config('app.debug') && ! (bool) env('MEILI_ENABLED', false)) {
            $this->warn('MEILI_ENABLED=false — aborting.');
            return self::FAILURE;
        }

        // Resolve host: prefer --host, then env, then autodetect local defaults
        $host = rtrim((string) ($this->option('host') ?: env('MEILI_HOST', '')), '/');
        if ($host === '') {
            // Try localhost
            if ($this->meiliHealthy('http://127.0.0.1:7700')) {
                $host = 'http://127.0.0.1:7700';
            } elseif ($this->meiliHealthy('http://meilisearch:7700')) {
                $host = 'http://meilisearch:7700';
            }
        }
        if ($host === '') {
            $this->error('MEILI_HOST not configured and autodetect failed. Pass --host or set MEILI_HOST.');
            return self::FAILURE;
        }
        $key = (string) ($this->option('key') ?: env('MEILI_KEY', ''));
        $http = Http::baseUrl($host)->acceptJson();
        if ($key !== '') $http = $http->withHeader('X-Meili-API-Key', $key);

        $wanted = $this->option('index');
        $targets = empty($wanted) ? ['contacts','leads','companies','deals'] : $wanted;
        $chunk = max(100, (int) $this->option('chunk'));

        foreach ($targets as $idx) {
            switch ($idx) {
                case 'contacts':
                    $this->reindexContacts($http, $chunk);
                    break;
                case 'leads':
                    $this->reindexLeads($http, $chunk);
                    break;
                case 'companies':
                    $this->reindexCompanies($http, $chunk);
                    break;
                case 'deals':
                    $this->reindexDeals($http, $chunk);
                    break;
                default:
                    $this->warn("Unknown index: {$idx}");
            }
        }

        $this->info('Reindex requested. Check Meilisearch tasks for completion.');
        return self::SUCCESS;
    }

    private function meiliHealthy(string $base): bool
    {
        try {
            $res = Http::timeout(2)->get(rtrim($base,'/').'/health');
            if ($res->ok()) {
                $json = $res->json();
                return is_array($json) && ($json['status'] ?? null) === 'available';
            }
        } catch (\Throwable) {}
        return false;
    }

    private function ensureIndex($http, string $name, array $settings = []): void
    {
        // Create index if needed: POST /indexes with { uid }
        $http->post('/indexes', ['uid' => $name])->throwIf(function ($r) {
            // 201/202 created/accepted; 409 conflict if already exists; 200 also possible
            return !in_array($r->status(), [200,201,202,409], true);
        });
        if (! empty($settings)) {
            // Update settings via PATCH /indexes/{uid}/settings
            $http->patch("/indexes/{$name}/settings", $settings)->throw();
        }
    }

    private function reindexContacts($http, int $chunk): void
    {
        $index = 'contacts';
        $this->info("Indexing {$index}...");
        $this->ensureIndex($http, $index, [
            'searchableAttributes' => ['name','first_name','last_name','email','phone','job_title','notes'],
            'filterableAttributes' => ['account_id','team_id','owner_id'],
        ]);
        Contact::query()->orderBy('id')->chunk($chunk, function ($rows) use ($http, $index): void {
            $docs = $rows->map(function (Contact $c) {
                $name = trim(($c->first_name.' '.$c->last_name)) ?: ($c->email ?? '');
                return [
                    'id' => $c->id,
                    'account_id' => $c->account_id,
                    'team_id' => $c->team_id,
                    'owner_id' => $c->owner_id,
                    'name' => $name,
                    'first_name' => $c->first_name,
                    'last_name' => $c->last_name,
                    'email' => $c->email,
                    'phone' => $c->phone,
                    'job_title' => $c->job_title,
                    'notes' => $c->notes,
                ];
            })->values()->all();
            if (! empty($docs)) $http->post("/indexes/{$index}/documents", $docs)->throw();
        });
    }

    private function reindexLeads($http, int $chunk): void
    {
        $index = 'leads';
        $this->info("Indexing {$index}...");
        $this->ensureIndex($http, $index, [
            'searchableAttributes' => ['name','source','status'],
            'filterableAttributes' => ['account_id','team_id','owner_id','status'],
        ]);
        Lead::query()->orderBy('id')->chunk($chunk, function ($rows) use ($http, $index): void {
            $docs = $rows->map(function (Lead $l) {
                return [
                    'id' => $l->id,
                    'account_id' => $l->account_id,
                    'team_id' => $l->team_id,
                    'owner_id' => $l->owner_id,
                    'name' => $l->name,
                    'source' => $l->source,
                    'status' => $l->status,
                    'score' => $l->score,
                ];
            })->values()->all();
            if (! empty($docs)) $http->post("/indexes/{$index}/documents", $docs)->throw();
        });
    }

    private function reindexCompanies($http, int $chunk): void
    {
        $index = 'companies';
        $this->info("Indexing {$index}...");
        $this->ensureIndex($http, $index, [
            'searchableAttributes' => ['name','domain','website','sector','notes'],
            'filterableAttributes' => ['account_id','team_id','owner_id','sector','country','region','city'],
        ]);
        Company::query()->orderBy('id')->chunk($chunk, function ($rows) use ($http, $index): void {
            $docs = $rows->map(function (Company $c) {
                return [
                    'id' => $c->id,
                    'account_id' => $c->account_id,
                    'team_id' => $c->team_id,
                    'owner_id' => $c->owner_id,
                    'name' => $c->name,
                    'domain' => $c->domain,
                    'website' => $c->website,
                    'sector' => $c->sector,
                    'city' => $c->city,
                    'region' => $c->region,
                    'country' => $c->country,
                    'notes' => $c->notes,
                ];
            })->values()->all();
            if (! empty($docs)) $http->post("/indexes/{$index}/documents", $docs)->throw();
        });
    }

    private function reindexDeals($http, int $chunk): void
    {
        $index = 'deals';
        $this->info("Indexing {$index}...");
        $this->ensureIndex($http, $index, [
            'searchableAttributes' => ['name','status'],
            'filterableAttributes' => ['account_id','team_id','owner_id','pipeline_id','stage_id','status','company_id','contact_id'],
        ]);
        Deal::query()->orderBy('id')->chunk($chunk, function ($rows) use ($http, $index): void {
            $docs = $rows->map(function (Deal $d) {
                return [
                    'id' => $d->id,
                    'account_id' => $d->account_id,
                    'team_id' => $d->team_id,
                    'owner_id' => $d->owner_id,
                    'pipeline_id' => $d->pipeline_id,
                    'stage_id' => $d->stage_id,
                    'company_id' => $d->company_id,
                    'contact_id' => $d->contact_id,
                    'name' => $d->name,
                    'status' => $d->status,
                    'amount' => (float) $d->amount,
                    'currency' => $d->currency,
                ];
            })->values()->all();
            if (! empty($docs)) $http->post("/indexes/{$index}/documents", $docs)->throw();
        });
    }
}
