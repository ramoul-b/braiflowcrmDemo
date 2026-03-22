<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class WorkflowRun extends Model
{
    use HasFactory;
    use HasUlids;

    public $incrementing = false;
    protected $keyType = 'string';

    /** @var list<string> */
    protected $fillable = [
        'account_id',
        'team_id',
        'workflow_id',
        'mode',
        'status',
        'candidates_count',
        'matched_count',
        'actions_count',
        'errors_count',
        'duration_ms',
        'summary_json',
        'triggered_by_type',
        'triggered_by_id',
        'started_at',
        'finished_at',
    ];

    protected function casts(): array
    {
        return [
            'summary_json' => 'array',
            'started_at' => 'datetime',
            'finished_at' => 'datetime',
        ];
    }

    public function workflow(): BelongsTo
    {
        return $this->belongsTo(Workflow::class);
    }

    public function items(): HasMany
    {
        return $this->hasMany(WorkflowRunItem::class, 'run_id');
    }
}
