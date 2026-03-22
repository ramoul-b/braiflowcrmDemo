<?php

namespace App\Observers;

use App\Models\Contact;
use App\Models\Lead;
use App\Models\Company;
use App\Models\Deal;
use App\Services\Search\MeiliSearchService;

class SearchIndexObserver
{
    public function created($model): void { $this->upsert($model); }
    public function updated($model): void { $this->upsert($model); }
    public function deleted($model): void { $this->delete($model); }

    private function upsert($model): void
    {
        if (! config('meilisearch.enabled')) {
            return;
        }

        $service = app(MeiliSearchService::class);
        $index = $service->indexName((string) $model->account_id, $this->typeOf($model));
        $service->upsertDocuments($index, [$this->documentOf($model)]);
    }

    private function delete($model): void
    {
        if (! config('meilisearch.enabled')) {
            return;
        }

        $service = app(MeiliSearchService::class);
        $index = $service->indexName((string) $model->account_id, $this->typeOf($model));
        $service->deleteDocuments($index, [(string) $model->getKey()]);
    }

    private function typeOf($model): string
    {
        return match (true) {
            $model instanceof Contact => 'contacts',
            $model instanceof Lead => 'leads',
            $model instanceof Company => 'companies',
            $model instanceof Deal => 'deals',
            default => 'misc',
        };
    }

    /**
     * @return array<string,mixed>
     */
    private function documentOf($model): array
    {
        $base = [
            'id' => (string) $model->getKey(),
            'account_id' => (string) $model->account_id,
            'team_id' => (string) ($model->team_id ?? ''),
            'owner_id' => (int) ($model->owner_id ?? 0),
            'created_at' => optional($model->created_at)->toISOString(),
        ];

        if ($model instanceof Contact) {
            return $base + [
                'first_name' => $model->first_name,
                'last_name' => $model->last_name,
                'email' => $model->email,
                'phone' => $model->phone,
            ];
        }

        if ($model instanceof Lead) {
            return $base + [
                'name' => $model->name,
                'status' => $model->status,
                'source' => $model->source,
            ];
        }

        if ($model instanceof Company) {
            return $base + [
                'name' => $model->name,
                'domain' => $model->domain,
                'website' => $model->website,
            ];
        }

        if ($model instanceof Deal) {
            return $base + [
                'name' => $model->name,
                'amount' => (float) $model->amount,
                'currency' => $model->currency,
                'stage_id' => (string) $model->stage_id,
            ];
        }

        return $base;
    }
}

