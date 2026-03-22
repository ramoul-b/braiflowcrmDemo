<?php

namespace Database\Seeders;

use App\Models\AiRequest;
use Illuminate\Database\Seeder;

class AiUsageSeeder extends Seeder
{
    public function run(): void
    {
        $accountId = '01kf38431q1ct3wjjt366jfcj7';
        $userId = 2;

        AiRequest::query()->where('account_id', $accountId)->delete();

        $now = now();
        $rows = [
            [
                'action' => 'summary',
                'model' => 'openai/gpt-4o-mini',
                'tokens' => 220,
                'cost_usd' => 0.07,
                'duration_ms' => 180,
                'status' => 'success',
                'created_at' => $now->copy()->subDays(2),
            ],
            [
                'action' => 'draft_email',
                'model' => 'openai/gpt-4o-mini',
                'tokens' => 310,
                'cost_usd' => 0.09,
                'duration_ms' => 240,
                'status' => 'success',
                'created_at' => $now->copy()->subDays(1),
            ],
            [
                'action' => 'summary',
                'model' => 'openai/gpt-4o-mini',
                'tokens' => 180,
                'cost_usd' => 0.05,
                'duration_ms' => 160,
                'status' => 'failed',
                'error_message' => 'rate_limited',
                'created_at' => $now->copy()->subHours(12),
            ],
        ];

        foreach ($rows as $row) {
            AiRequest::query()->create([
                'account_id' => $accountId,
                'user_id' => $userId,
                'action' => $row['action'],
                'model' => $row['model'],
                'tokens' => $row['tokens'],
                'cost_usd' => $row['cost_usd'],
                'duration_ms' => $row['duration_ms'],
                'status' => $row['status'],
                'error_message' => $row['error_message'] ?? null,
                'request_meta' => ['seed' => true],
                'response_meta' => ['seed' => true],
                'created_at' => $row['created_at'],
                'updated_at' => $row['created_at'],
            ]);
        }
    }
}
