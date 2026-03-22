<?php

namespace App\Jobs;

use App\Models\Workflow;
use App\Services\WorkflowRunService;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;

class RunWorkflow implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public function __construct(
        public readonly string $workflowId,
        public readonly string $mode = 'execute',
        public readonly int $limit = 200,
        public readonly int $maxDurationMs = 5000,
    ) {
    }

    public function handle(WorkflowRunService $runService): void
    {
        $workflow = Workflow::query()->find($this->workflowId);
        if (! $workflow || ! $workflow->active || $workflow->status !== 'active') {
            return;
        }

        $mode = $this->mode === 'simulate' ? 'simulate' : 'execute';
        $lockKey = null;

        if ($mode === 'execute') {
            $lockKey = 'workflow:execute_lock:' . $workflow->id;
            if (! Cache::add($lockKey, now()->toIsoString(), 60)) {
                Log::warning('workflow.run.locked', ['workflow_id' => $workflow->id]);
                return;
            }
        }

        try {
            $runService->runTest($workflow, [
                'mode' => $mode,
                'limit' => $this->limit,
                'max_duration_ms' => $this->maxDurationMs,
                'triggered_by_type' => 'system',
                'triggered_by_id' => 'scheduler',
            ]);
        } catch (\Throwable $e) {
            Log::error('workflow.run.failed', [
                'workflow_id' => $workflow->id,
                'mode' => $mode,
                'error' => $e->getMessage(),
            ]);
            throw $e;
        } finally {
            if ($lockKey) {
                Cache::forget($lockKey);
            }
        }
    }
}
