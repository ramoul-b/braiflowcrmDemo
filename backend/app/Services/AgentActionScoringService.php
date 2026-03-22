<?php

namespace App\Services;

use App\Models\AgentAction;
use App\Models\AgentRun;

class AgentActionScoringService
{
    /**
     * @return array{score:int,band:string,rules:array<int,array{rule:string,impact:int,applied:bool}>}
     */
    public function scoreAction(AgentAction $action): array
    {
        $rules = [
            ['rule' => 'base', 'impact' => 100, 'applied' => true],
            ['rule' => 'status_proposed', 'impact' => -35, 'applied' => $action->status === 'proposed'],
            ['rule' => 'status_approved_waiting_execution', 'impact' => -20, 'applied' => $action->status === 'approved'],
            ['rule' => 'status_rejected', 'impact' => -75, 'applied' => $action->status === 'rejected'],
            ['rule' => 'status_executed', 'impact' => 0, 'applied' => $action->status === 'executed'],
            ['rule' => 'requires_approval', 'impact' => -5, 'applied' => (bool) $action->requires_approval],
            ['rule' => 'approved_decision', 'impact' => 5, 'applied' => $this->hasDecision($action, 'approved')],
            ['rule' => 'rejected_decision', 'impact' => -15, 'applied' => $this->hasDecision($action, 'rejected')],
            ['rule' => 'execution_error_json', 'impact' => -35, 'applied' => ! empty((array) ($action->error_json ?? []))],
            ['rule' => 'execution_result_error', 'impact' => -35, 'applied' => $this->executionStatus($action) === 'error'],
            ['rule' => 'execution_result_success', 'impact' => 10, 'applied' => $this->executionStatus($action) === 'success'],
        ];

        $score = 0;
        foreach ($rules as $rule) {
            if ($rule['applied']) {
                $score += $rule['impact'];
            }
        }
        $score = max(0, min(100, $score));

        return [
            'score' => $score,
            'band' => $this->band($score),
            'rules' => $rules,
        ];
    }

    /**
     * @return array{score:int,band:string,actions:int,avg_action_score:float}
     */
    public function scoreRun(AgentRun $run): array
    {
        $actions = $run->actions ?? collect();
        $count = $actions->count();
        $avg = 0.0;
        if ($count > 0) {
            $sum = $actions->sum(function (AgentAction $action): int {
                return $this->scoreAction($action)['score'];
            });
            $avg = round($sum / $count, 2);
        }

        $statusImpact = match ((string) $run->status) {
            'success' => 5,
            'running' => -10,
            'failed', 'error' => -25,
            default => 0,
        };

        $score = (int) round(max(0, min(100, $avg + $statusImpact)));

        return [
            'score' => $score,
            'band' => $this->band($score),
            'actions' => $count,
            'avg_action_score' => $avg,
        ];
    }

    private function hasDecision(AgentAction $action, string $decision): bool
    {
        $approvals = $action->approvals ?? collect();
        return $approvals->contains(fn ($approval): bool => (string) ($approval->decision ?? '') === $decision);
    }

    private function executionStatus(AgentAction $action): ?string
    {
        $execution = (array) ($action->execution_json ?? []);
        $status = $execution['status'] ?? null;
        return is_string($status) ? strtolower($status) : null;
    }

    private function band(int $score): string
    {
        return match (true) {
            $score >= 85 => 'excellent',
            $score >= 70 => 'good',
            $score >= 50 => 'fair',
            default => 'poor',
        };
    }
}

