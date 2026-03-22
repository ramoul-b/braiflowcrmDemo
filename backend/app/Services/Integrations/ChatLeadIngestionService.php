<?php

namespace App\Services\Integrations;

use App\Models\Account;
use App\Models\Activity;
use App\Models\ChatLeadIngest;
use App\Models\Company;
use App\Models\Lead;
use App\Models\Team;
use App\Models\User;
use App\Models\Webhook;
use Illuminate\Support\Facades\DB;

class ChatLeadIngestionService
{
    /**
     * @param  array<string, mixed>  $payload
     * @return array{
     *   idempotent: bool,
     *   ingest_id: string,
     *   lead_id: string|null,
     *   company_id: string|null,
     *   activity_id: string|null
     * }
     */
    public function ingest(Webhook $webhook, array $payload, string $idempotencyKey): array
    {
        $conversationId = trim((string) ($payload['conversation_id'] ?? ''));

        /** @var ChatLeadIngest|null $existing */
        $existing = ChatLeadIngest::query()
            ->where('account_id', $webhook->account_id)
            ->where('idempotency_key', $idempotencyKey)
            ->first();

        if ($existing !== null && $existing->status === 'processed') {
            return [
                'idempotent' => true,
                'ingest_id' => (string) $existing->id,
                'lead_id' => $existing->lead_id ? (string) $existing->lead_id : null,
                'company_id' => $existing->company_id ? (string) $existing->company_id : null,
                'activity_id' => $existing->activity_id ? (string) $existing->activity_id : null,
            ];
        }

        return DB::transaction(function () use ($webhook, $payload, $idempotencyKey, $conversationId): array {
            $ingest = ChatLeadIngest::query()->firstOrCreate(
                [
                    'account_id' => $webhook->account_id,
                    'idempotency_key' => $idempotencyKey,
                ],
                [
                    'webhook_id' => $webhook->id,
                    'conversation_id' => $conversationId !== '' ? $conversationId : null,
                    'status' => 'processing',
                    'payload_json' => $payload,
                ]
            );

            if (! $ingest->wasRecentlyCreated && $ingest->status === 'processed') {
                return [
                    'idempotent' => true,
                    'ingest_id' => (string) $ingest->id,
                    'lead_id' => $ingest->lead_id ? (string) $ingest->lead_id : null,
                    'company_id' => $ingest->company_id ? (string) $ingest->company_id : null,
                    'activity_id' => $ingest->activity_id ? (string) $ingest->activity_id : null,
                ];
            }

            $actor = $this->resolveActor($webhook->account_id);
            $team = $this->resolveTeam($webhook->account_id, $actor);
            $account = Account::query()->findOrFail($webhook->account_id);

            $company = $this->upsertCompany($payload, $account, $team, $actor);
            $lead = $this->upsertLead($payload, $account, $team, $actor, $company, $conversationId, $idempotencyKey);
            $activity = $this->createActivity($payload, $account, $team, $actor, $lead, $conversationId);

            $ingest->fill([
                'webhook_id' => $webhook->id,
                'conversation_id' => $conversationId !== '' ? $conversationId : null,
                'lead_id' => $lead?->id,
                'company_id' => $company?->id,
                'activity_id' => $activity?->id,
                'status' => 'processed',
                'payload_json' => $payload,
                'processed_at' => now(),
            ])->save();

            return [
                'idempotent' => false,
                'ingest_id' => (string) $ingest->id,
                'lead_id' => $lead?->id ? (string) $lead->id : null,
                'company_id' => $company?->id ? (string) $company->id : null,
                'activity_id' => $activity?->id ? (string) $activity->id : null,
            ];
        });
    }

    private function resolveActor(string $accountId): User
    {
        $owner = User::query()
            ->where('account_id', $accountId)
            ->whereHas('roles', fn ($q) => $q->where('name', 'owner'))
            ->orderBy('id')
            ->first();

        if ($owner !== null) {
            return $owner;
        }

        $fallback = User::query()
            ->where('account_id', $accountId)
            ->orderBy('id')
            ->first();

        if ($fallback === null) {
            throw new \RuntimeException('No user found for account.');
        }

        return $fallback;
    }

    private function resolveTeam(string $accountId, User $actor): Team
    {
        if (! empty($actor->team_id)) {
            $actorTeam = Team::query()
                ->where('account_id', $accountId)
                ->where('id', $actor->team_id)
                ->first();
            if ($actorTeam !== null) {
                return $actorTeam;
            }
        }

        $defaultTeam = Team::query()
            ->where('account_id', $accountId)
            ->where('is_default', true)
            ->first();
        if ($defaultTeam !== null) {
            return $defaultTeam;
        }

        $firstTeam = Team::query()->where('account_id', $accountId)->orderBy('created_at')->first();
        if ($firstTeam !== null) {
            return $firstTeam;
        }

        return Team::query()->create([
            'account_id' => $accountId,
            'name' => 'Default',
            'is_default' => true,
        ]);
    }

    /**
     * @param array<string, mixed> $payload
     */
    private function upsertCompany(array $payload, Account $account, Team $team, User $actor): ?Company
    {
        $companyData = is_array($payload['company'] ?? null) ? $payload['company'] : [];
        $name = trim((string) ($companyData['name'] ?? ''));
        $website = trim((string) ($companyData['website'] ?? ''));
        $domain = $this->extractDomain($website, trim((string) ($companyData['domain'] ?? '')));

        if ($name === '' && $domain === '') {
            return null;
        }

        $query = Company::query()->where('account_id', $account->id);
        if ($domain !== '') {
            $query->where('domain', $domain);
        } elseif ($name !== '') {
            $query->whereRaw('LOWER(name) = ?', [mb_strtolower($name)]);
        }

        /** @var Company|null $company */
        $company = $query->first();
        if ($company !== null) {
            $updates = [];
            if ($company->website === null && $website !== '') {
                $updates['website'] = $website;
            }
            if ($company->domain === null && $domain !== '') {
                $updates['domain'] = $domain;
            }
            if (! empty($updates)) {
                $company->fill($updates)->save();
            }

            return $company;
        }

        return Company::query()->create([
            'account_id' => $account->id,
            'team_id' => $team->id,
            'owner_id' => $actor->id,
            'name' => $name !== '' ? $name : strtoupper((string) $domain),
            'domain' => $domain !== '' ? $domain : null,
            'website' => $website !== '' ? $website : null,
            'notes' => 'Created from chat lead ingestion.',
        ]);
    }

    /**
     * @param array<string, mixed> $payload
     */
    private function upsertLead(
        array $payload,
        Account $account,
        Team $team,
        User $actor,
        ?Company $company,
        string $conversationId,
        string $idempotencyKey
    ): Lead {
        $contact = is_array($payload['contact'] ?? null) ? $payload['contact'] : [];
        $leadData = is_array($payload['lead'] ?? null) ? $payload['lead'] : [];

        $contactName = trim((string) ($contact['name'] ?? ''));
        $contactEmail = strtolower(trim((string) ($contact['email'] ?? '')));
        $contactPhone = trim((string) ($contact['phone'] ?? ''));
        $source = trim((string) ($payload['source'] ?? 'website_chat'));
        $summary = trim((string) ($leadData['summary'] ?? ''));
        $intent = trim((string) ($leadData['intent'] ?? ''));
        $timeline = trim((string) ($leadData['timeline'] ?? ''));
        $score = $this->normalizeScore($leadData['score'] ?? null);
        $amount = $this->normalizeAmount($leadData['budget'] ?? null);
        $currency = strtoupper(trim((string) ($leadData['currency'] ?? $account->currency ?? 'EUR')));

        $leadName = $contactName;
        if ($leadName === '' && $company !== null) {
            $leadName = $company->name;
        }
        if ($leadName === '' && $contactEmail !== '') {
            $leadName = (string) explode('@', $contactEmail)[0];
        }
        if ($leadName === '') {
            $leadName = 'Website chat lead';
        }

        $existingQuery = Lead::query()->where('account_id', $account->id);
        if ($contactEmail !== '') {
            $existingQuery->where('custom_fields->email', $contactEmail);
        } elseif ($contactPhone !== '') {
            $existingQuery->where('custom_fields->phone', $contactPhone);
        } else {
            $existingQuery->where('custom_fields->conversation_id', $conversationId);
        }

        /** @var Lead|null $lead */
        $lead = $existingQuery->orderByDesc('created_at')->first();

        $customFields = [
            'conversation_id' => $conversationId !== '' ? $conversationId : null,
            'idempotency_key' => $idempotencyKey,
            'email' => $contactEmail !== '' ? $contactEmail : null,
            'phone' => $contactPhone !== '' ? $contactPhone : null,
            'company' => $company?->name,
            'company_id' => $company?->id,
            'intent' => $intent !== '' ? $intent : null,
            'timeline' => $timeline !== '' ? $timeline : null,
            'summary' => $summary !== '' ? $summary : null,
            'messages' => $this->normalizeMessages($payload['messages'] ?? []),
        ];

        if ($lead !== null) {
            $lead->fill([
                'team_id' => $lead->team_id ?: $team->id,
                'owner_id' => $lead->owner_id ?: $actor->id,
                'name' => $lead->name ?: $leadName,
                'source' => $lead->source ?: $source,
                'score' => $score ?? $lead->score,
                'amount' => $amount ?? $lead->amount,
                'currency' => $currency !== '' ? $currency : $lead->currency,
                'custom_fields' => array_filter($customFields, fn ($value) => $value !== null),
            ])->save();

            return $lead;
        }

        return Lead::query()->create([
            'account_id' => $account->id,
            'team_id' => $team->id,
            'owner_id' => $actor->id,
            'name' => $leadName,
            'status' => 'new',
            'source' => $source !== '' ? $source : 'website_chat',
            'score' => $score,
            'amount' => $amount,
            'currency' => $currency !== '' ? $currency : 'EUR',
            'custom_fields' => array_filter($customFields, fn ($value) => $value !== null),
        ]);
    }

    /**
     * @param array<string, mixed> $payload
     */
    private function createActivity(
        array $payload,
        Account $account,
        Team $team,
        User $actor,
        Lead $lead,
        string $conversationId
    ): Activity {
        $leadData = is_array($payload['lead'] ?? null) ? $payload['lead'] : [];
        $summary = trim((string) ($leadData['summary'] ?? ''));
        $intent = trim((string) ($leadData['intent'] ?? ''));
        $source = trim((string) ($payload['source'] ?? 'website_chat'));

        $notes = [
            'Source: '.($source !== '' ? $source : 'website_chat'),
            $conversationId !== '' ? 'Conversation: '.$conversationId : null,
            $intent !== '' ? 'Intent: '.$intent : null,
            $summary !== '' ? 'Summary: '.$summary : null,
        ];

        return Activity::query()->create([
            'account_id' => $account->id,
            'team_id' => $team->id,
            'owner_id' => $actor->id,
            'type' => 'task',
            'subject' => 'AI chat lead: '.$lead->name,
            'related_type' => Lead::class,
            'related_id' => $lead->id,
            'notes' => implode("\n", array_values(array_filter($notes))),
        ]);
    }

    private function extractDomain(string $website, string $domain): string
    {
        $candidate = trim($domain);
        if ($candidate === '' && $website !== '') {
            $host = parse_url($website, PHP_URL_HOST);
            $candidate = is_string($host) ? $host : $website;
        }

        $candidate = strtolower(trim($candidate));
        $candidate = preg_replace('/^https?:\/\//', '', $candidate) ?? $candidate;
        $candidate = preg_replace('/^www\./', '', $candidate) ?? $candidate;
        $candidate = trim((string) explode('/', $candidate)[0]);

        return $candidate;
    }

    private function normalizeScore(mixed $score): ?int
    {
        if (! is_numeric($score)) {
            return null;
        }

        return max(0, min(100, (int) $score));
    }

    private function normalizeAmount(mixed $amount): ?float
    {
        if (! is_numeric($amount)) {
            return null;
        }

        $value = (float) $amount;
        if ($value < 0) {
            return null;
        }

        return round($value, 2);
    }

    /**
     * @param mixed $messages
     * @return array<int, array{role:string,text:string}>
     */
    private function normalizeMessages(mixed $messages): array
    {
        if (! is_array($messages)) {
            return [];
        }

        $normalized = [];
        foreach ($messages as $entry) {
            if (! is_array($entry)) {
                continue;
            }

            $role = trim((string) ($entry['role'] ?? ''));
            $text = trim((string) ($entry['text'] ?? ''));
            if ($role === '' || $text === '') {
                continue;
            }

            $normalized[] = ['role' => $role, 'text' => $text];
            if (count($normalized) >= 30) {
                break;
            }
        }

        return $normalized;
    }
}

