<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class WorkflowRunItem extends Model
{
    use HasFactory;
    use HasUlids;

    public $incrementing = false;
    protected $keyType = 'string';

    /** @var list<string> */
    protected $fillable = [
        'run_id',
        'account_id',
        'workflow_id',
        'entity_type',
        'entity_id',
        'matched',
        'evaluation_json',
        'actions_json',
        'error_json',
    ];

    protected function casts(): array
    {
        return [
            'matched' => 'boolean',
            'evaluation_json' => 'array',
            'actions_json' => 'array',
            'error_json' => 'array',
        ];
    }

    public function run(): BelongsTo
    {
        return $this->belongsTo(WorkflowRun::class, 'run_id');
    }

    public function workflow(): BelongsTo
    {
        return $this->belongsTo(Workflow::class);
    }
}
