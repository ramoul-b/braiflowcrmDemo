<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Services\Api\ApiService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class AdminOpsController extends Controller
{
    public function queues(Request $request): JsonResponse
    {
        $metrics = [
            'driver' => config('queue.default'),
            'jobs' => null, // Backward compatibility
            'failed' => null, // Backward compatibility
            'jobs_total' => null,
            'failed_total' => null,
            'failed_24h' => null,
            'queue_depth' => [],
            'oldest_pending_seconds' => null,
            'last_failed' => null,
            'health' => [
                'status' => 'ok',
                'checks' => [],
            ],
        ];

        if (Schema::hasTable('jobs')) {
            $jobsTotal = (int) DB::table('jobs')->count();
            $metrics['jobs'] = $jobsTotal;
            $metrics['jobs_total'] = $jobsTotal;

            $byQueue = DB::table('jobs')
                ->select('queue', DB::raw('COUNT(*) as total'))
                ->groupBy('queue')
                ->get();
            $metrics['queue_depth'] = $byQueue->map(fn ($row) => [
                'queue' => (string) ($row->queue ?? 'default'),
                'total' => (int) ($row->total ?? 0),
            ])->values()->all();

            $oldestAvailableAt = DB::table('jobs')->min('available_at');
            if (is_numeric($oldestAvailableAt)) {
                $metrics['oldest_pending_seconds'] = max(0, now()->timestamp - (int) $oldestAvailableAt);
            }
        }
        if (Schema::hasTable('failed_jobs')) {
            $failedTotal = (int) DB::table('failed_jobs')->count();
            $metrics['failed'] = $failedTotal;
            $metrics['failed_total'] = $failedTotal;
            $metrics['failed_24h'] = (int) DB::table('failed_jobs')
                ->where('failed_at', '>=', now()->subDay())
                ->count();
            $last = DB::table('failed_jobs')->orderByDesc('failed_at')->first();
            if ($last) {
                $metrics['last_failed'] = [
                    'id' => $last->id ?? null,
                    'connection' => $last->connection ?? null,
                    'queue' => $last->queue ?? null,
                    'failed_at' => $last->failed_at ?? null,
                    'exception' => isset($last->exception) ? (is_string($last->exception) ? mb_substr($last->exception, 0, 400) : null) : null,
                ];
            }
        }

        $checks = [];
        if (is_int($metrics['failed_24h']) && $metrics['failed_24h'] > 0) {
            $checks[] = "failed_24h={$metrics['failed_24h']}";
        }
        if (is_int($metrics['oldest_pending_seconds']) && $metrics['oldest_pending_seconds'] > 900) {
            $checks[] = "oldest_pending_seconds={$metrics['oldest_pending_seconds']}";
        }
        if (is_int($metrics['jobs_total']) && $metrics['jobs_total'] > 1000) {
            $checks[] = "jobs_total={$metrics['jobs_total']}";
        }

        $status = 'ok';
        if (count($checks) >= 2) {
            $status = 'critical';
        } elseif (count($checks) === 1) {
            $status = 'warning';
        }
        $metrics['health'] = ['status' => $status, 'checks' => $checks];

        return ApiService::response(['message' => 'Queue metrics', 'data' => $metrics]);
    }

    public function retryLastFailed(Request $request): JsonResponse
    {
        if (! Schema::hasTable('failed_jobs')) {
            return ApiService::response(['message' => 'No failed_jobs table'], 404);
        }
        $last = DB::table('failed_jobs')->orderByDesc('failed_at')->value('id');
        if (! $last) {
            return ApiService::response(['message' => 'No failed job'], 404);
        }

        Artisan::call('queue:retry', [ 'id' => $last ]);

        try {
            /** @var \App\Models\User $actor */ $actor = $request->user();
            AuditLog::create([
                'account_id' => $actor->account_id,
                'team_id' => $actor->team_id,
                'actor_id' => $actor->id,
                'module' => 'ops',
                'action' => 'queue_retry',
                'target_id' => (string) $last,
                'ip' => $request->ip(),
                'ua' => (string) $request->userAgent(),
                'diff_json' => null,
            ]);
        } catch (\Throwable) {}

        return ApiService::response(['message' => 'Retry dispatched', 'data' => ['id' => $last]]);
    }
}
