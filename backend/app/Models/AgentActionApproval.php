<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AgentActionApproval extends Model
{
    use HasFactory;
    use HasUlids;

    public $incrementing = false;
    protected $keyType = 'string';

    /** @var list<string> */
    protected $fillable = [
        'agent_action_id',
        'account_id',
        'approved_by',
        'decision',
        'comment',
        'decided_at',
    ];

    public function action(): BelongsTo
    {
        return $this->belongsTo(AgentAction::class, 'agent_action_id');
    }

    protected function casts(): array
    {
        return [
            'decided_at' => 'datetime',
        ];
    }
}
