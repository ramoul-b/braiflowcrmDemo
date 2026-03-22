<?php

namespace App\Services\Search;

use Illuminate\Support\Facades\Http;

class MeiliSearchService
{
    private string $host;
    private string $key;
    private float $timeout;

    public function __construct()
    {
        $this->host = rtrim((string) config('meilisearch.host'), '/');
        $this->key = (string) config('meilisearch.key');
        $this->timeout = (float) config('meilisearch.timeout', 2.0);
    }

    public function indexName(string $accountId, string $type): string
    {
        return 'ms_'.str_replace(['-',':'], '_', $accountId).'_'.$type;
    }

    /**
     * @param array<int,array<string,mixed>> $docs
     */
    public function upsertDocuments(string $index, array $docs): void
    {
        $url = $this->host.'/indexes/'.urlencode($index).'/documents';
        $this->request('POST', $url, $docs);
    }

    /**
     * @param array<int,string> $ids
     */
    public function deleteDocuments(string $index, array $ids): void
    {
        $url = $this->host.'/indexes/'.urlencode($index).'/documents/delete-batch';
        $this->request('POST', $url, $ids);
    }

    /**
     * @param array<string,mixed> $options
     * @return array<string,mixed>
     */
    public function search(string $index, string $q, array $options = []): array
    {
        $url = $this->host.'/indexes/'.urlencode($index).'/search';
        return $this->request('POST', $url, array_merge(['q' => $q], $options));
    }

    /**
     * @param array<mixed> $body
     * @return array<string,mixed>
     */
    private function request(string $method, string $url, array $body = []): array
    {
        $headers = [];
        if ($this->key !== '') {
            // Meilisearch supports both headers; using X-Meili-API-Key for compatibility
            $headers['X-Meili-API-Key'] = $this->key;
        }

        $resp = Http::withHeaders($headers)
            ->timeout($this->timeout)
            ->acceptJson()
            ->{$method === 'GET' ? 'get' : strtolower($method)}($url, $method === 'POST' ? $body : []);

        if (! $resp->successful()) {
            throw new \RuntimeException('Meilisearch request failed: '.$resp->status());
        }

        return (array) $resp->json();
    }
}

