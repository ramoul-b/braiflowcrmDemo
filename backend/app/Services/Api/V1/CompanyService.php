<?php

namespace App\Services\Api\V1;

use App\Exceptions\ApiException;
use App\Models\Company;
use Symfony\Component\HttpFoundation\Response as ResponseAlias;

class CompanyService
{
    public function create(array $data): Company
    {
        $data = $this->deriveDomainAndWebsite($data);
        $this->assertNoDuplicateDomain($data);

        $company = Company::create($data);

        return $company->refresh();
    }

    public function update(Company $company, array $data): Company
    {
        $data = $this->deriveDomainAndWebsite($data, $company);
        $this->assertNoDuplicateDomain($data, $company);

        $company->update($data);

        return $company->refresh();
    }

    private function assertNoDuplicateDomain(array $data, ?Company $ignore = null): void
    {
        if (empty($data['domain'])) {
            return;
        }

        $query = Company::query()->where('domain', $data['domain']);
        if ($ignore) {
            $query->whereKeyNot($ignore->getKey());
        }
        $existing = $query->first();
        if ($existing) {
            throw new ApiException(
                message: __('messages.companies.duplicate_domain'),
                status: ResponseAlias::HTTP_CONFLICT,
                context: ['conflicts' => ['domain' => $data['domain']]]
            );
        }
    }

    /**
     * Ensure domain/website coherence: if only one is provided, derive the other.
     */
    private function deriveDomainAndWebsite(array $data, ?Company $current = null): array
    {
        $domain = trim((string) ($data['domain'] ?? ''));
        $website = trim((string) ($data['website'] ?? ''));

        // If website provided without domain → derive domain from URL
        if ($website !== '' && $domain === '') {
            $host = null;
            try {
                $url = $website;
                if (! preg_match('/^https?:\/\//i', $url)) {
                    $url = 'https://' . $url;
                }
                $host = parse_url($url, PHP_URL_HOST);
            } catch (\Throwable) {
                $host = null;
            }
            if ($host) {
                $domain = strtolower($host);
            }
        }

        // If domain provided without website → derive website with https
        if ($domain !== '' && $website === '') {
            $website = 'https://' . $domain;
        }

        // Normalize
        if ($domain !== '') $data['domain'] = strtolower($domain);
        if ($website !== '') $data['website'] = $website;

        return $data;
    }
}
