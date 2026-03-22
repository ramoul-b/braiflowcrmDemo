<?php

namespace App\Services\Italy;

use App\Models\SdiMessage;
use Carbon\CarbonImmutable;

class SdiRetryService
{
    public function processPending(?int $maxAttempts = null, ?int $intervalMinutes = null): int
    {
        $now = CarbonImmutable::now();
        $cfgMax = $maxAttempts ?? (int) config('italy.sdi.retry.max_attempts', 3);
        $cfgBase = $intervalMinutes ?? (int) config('italy.sdi.retry.base_interval_minutes', 15);
        $candidates = SdiMessage::query()
            ->whereIn('status', ['pending','failed'])
            ->limit(200)
            ->get();
        $count = 0;
        foreach ($candidates as $msg) {
            $attempts = (int) ($msg->attempts ?? 0);
            $backoff = max(1, $cfgBase) * (2 ** max(0, $attempts));
            $last = $msg->last_attempt_at ? CarbonImmutable::parse($msg->last_attempt_at) : null;
            $eligible = $last === null || $last->addMinutes($backoff) <= $now;
            if (! $eligible) {
                continue;
            }
            if ($msg->attempts >= $cfgMax) {
                continue;
            }
            $msg->attempts = (int) $msg->attempts + 1;
            $msg->last_attempt_at = $now;
            $msg->status = 'pending';
            $msg->save();
            // In a real integration, re‑dispatch a send task to SDI provider here.
            $count++;
        }
        return $count;
    }
}
