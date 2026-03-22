<?php

namespace App\Console\Commands;

use App\Models\Account;
use App\Models\Workflow;
use App\Jobs\RunWorkflow;
use App\Services\WorkflowRunService;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Log;

class WorkflowsRun extends Command
{
    protected $signature = 'workflows:run {--type=} {--account=} {--mode=execute} {--limit=200} {--max-duration=5000} {--sync=false}';

    protected $description = 'Run active workflows (optionally filter by type/account, async by default)';

    public function handle(WorkflowRunService $runService): int
    {
        $type = (string) ($this->option('type') ?? '');
        $accountId = (string) ($this->option('account') ?? '');
        $mode = (string) ($this->option('mode') ?? 'execute');
        $mode = $mode === 'simulate' ? 'simulate' : 'execute';
        $limit = (int) ($this->option('limit') ?? 200);
        $maxDurationMs = (int) ($this->option('max-duration') ?? 5000);
        $sync = filter_var($this->option('sync'), FILTER_VALIDATE_BOOLEAN);

        $query = Workflow::query()
            ->where('active', true)
            ->where('status', 'active');
        if ($type !== '') {
            $query->where('type', $type);
        }
        if ($accountId !== '') {
            $query->where('account_id', $accountId);
        }

        $count = 0;
        foreach ($query->cursor() as $wf) {
            if ($sync) {
                $this->info("Running workflow {$wf->id} ({$wf->name})...");
                $res = $runService->runTest($wf, [
                    'mode' => $mode,
                    'limit' => $limit,
                    'max_duration_ms' => $maxDurationMs,
                    'triggered_by_type' => 'system',
                    'triggered_by_id' => 'scheduler',
                ]);
                $this->line('  candidates: '.($res['metrics']['candidates'] ?? 0));
            } else {
                RunWorkflow::dispatch($wf->id, $mode, $limit, $maxDurationMs);
                Log::info('workflow.run.scheduled', ['workflow_id' => $wf->id, 'mode' => $mode]);
            }
            $count++;
        }

        $this->info("Done. Ran {$count} workflow(s).");
        return self::SUCCESS;
    }
}
