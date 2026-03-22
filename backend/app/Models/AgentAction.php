<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class AgentAction extends Model
{
    use HasFactory;
    use HasUlids;

    public $incrementing = false;
    protected $keyType = 'string';

    /** @var list<string> */
    protected $fillable = [
        'run_id',
        'agent_id',
        'account_id',
        'status',
        'action_type',
        'payload_json',
        'entity_type',
        'entity_id',
        'requires_approval',
        'idempotency_key',
        'executed_at',
        'error_json',
        'execution_json',
    ];

    protected function casts(): array
    {
        return [
            'payload_json' => 'array',
            'requires_approval' => 'boolean',
            'executed_at' => 'datetime',
            'error_json' => 'array',
            'execution_json' => 'array',
        ];
    }

    public function run(): BelongsTo
    {
        return $this->belongsTo(AgentRun::class, 'run_id');
    }

    public function agent(): BelongsTo
    {
        return $this->belongsTo(Agent::class);
    }

    public function approvals(): HasMany
    {
        return $this->hasMany(AgentActionApproval::class, 'agent_action_id');
    }
}
