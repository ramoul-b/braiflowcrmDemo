<?php

namespace App\Policies;

use App\Models\User;
use App\Models\Workflow;

class WorkflowPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->can('workflow.view') || $user->can('workflows.view');
    }

    public function create(User $user): bool
    {
        return $user->can('workflow.edit') || $user->can('workflows.create');
    }

    public function view(User $user, Workflow $workflow): bool
    {
        return $user->account_id === $workflow->account_id
            && ($user->can('workflow.view') || $user->can('workflows.view'));
    }

    public function update(User $user, Workflow $workflow): bool
    {
        return $user->account_id === $workflow->account_id
            && ($user->can('workflow.edit') || $user->can('workflows.update'));
    }

    public function delete(User $user, Workflow $workflow): bool
    {
        return $user->account_id === $workflow->account_id
            && ($user->can('workflow.edit') || $user->can('workflows.delete'));
    }

    public function runSimulate(User $user, Workflow $workflow): bool
    {
        return $user->account_id === $workflow->account_id
            && ($user->can('workflow.run_simulate') || $user->can('workflows.run') || $user->can('workflows.view'));
    }

    public function runExecute(User $user, Workflow $workflow): bool
    {
        return $user->account_id === $workflow->account_id
            && ($user->can('workflow.run_execute') || $user->can('workflows.run'));
    }

    public function runsView(User $user, Workflow $workflow): bool
    {
        return $user->account_id === $workflow->account_id
            && ($user->can('workflow.runs.view') || $user->can('workflows.view'));
    }

    public function logs(User $user, Workflow $workflow): bool
    {
        return $this->runsView($user, $workflow);
    }
}
