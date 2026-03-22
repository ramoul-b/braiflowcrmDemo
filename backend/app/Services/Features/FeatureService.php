<?php

namespace App\Services\Features;

use App\Exceptions\FeatureDisabledException;
use App\Models\Account;
use App\Services\License\LicenseService;

class FeatureService
{
    private const DEFAULT_ENABLED = [
        'automations' => true,
        'agents_ai' => true,
        'agents_ai_auto' => true,
    ];

    public function __construct(private readonly LicenseService $license)
    {
    }

    public function enabled(string $featureKey, ?Account $account = null): bool
    {
        if ($this->license->isRequired() && ! $this->license->isActive()) {
            return false;
        }

        if (! $account) {
            return false;
        }

        $features = (array) ($account->features ?? []);

        if ($featureKey === 'core_crm') {
            if ($features === []) {
                return true;
            }
            $packs = (array) ($features['packs'] ?? []);
            return in_array('base', $packs, true) || array_key_exists('core_crm', $features);
        }

        if (str_starts_with($featureKey, 'pack_')) {
            return $this->hasPack($features, $featureKey);
        }

        if (array_key_exists($featureKey, $features)) {
            return (bool) $features[$featureKey];
        }

        if (array_key_exists($featureKey, self::DEFAULT_ENABLED)) {
            if ($featureKey === 'agents_ai_auto') {
                return $this->enabled('agents_ai', $account) && (bool) self::DEFAULT_ENABLED[$featureKey];
            }
            return (bool) self::DEFAULT_ENABLED[$featureKey];
        }

        return false;
    }

    public function ensure(string $featureKey, ?Account $account = null): void
    {
        if (! $this->enabled($featureKey, $account)) {
            throw new FeatureDisabledException($featureKey);
        }
    }

    /**
     * @return array<string, mixed>
     */
    public function limits(string $featureKey, ?Account $account = null): array
    {
        if (! $account) {
            return [];
        }

        $features = (array) ($account->features ?? []);
        $limits = (array) ($features['limits'] ?? []);
        $featureLimits = (array) ($limits[$featureKey] ?? []);

        return $featureLimits;
    }

    /**
     * @param array<string, mixed> $features
     */
    private function hasPack(array $features, string $featureKey): bool
    {
        $packs = (array) ($features['packs'] ?? []);
        $packValue = $features[$featureKey] ?? null;

        if ($packValue !== null) {
            return (bool) $packValue;
        }

        return match ($featureKey) {
            'pack_it' => in_array('italy', $packs, true) || in_array('it', $packs, true),
            'pack_fr' => in_array('france', $packs, true) || in_array('fr', $packs, true),
            default => false,
        };
    }
}
