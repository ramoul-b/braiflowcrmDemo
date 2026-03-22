<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Agent extends Model
{
    use HasFactory;
    use HasUlids;

    public $incrementing = false;
    protected $keyType = 'string';

    /** @var list<string> */
    protected $fillable = [
        'account_id',
        'name',
        'role',
        'scope_json',
        'model_provider',
        'model_name',
        'is_active',
        'current_config_version_id',
        'created_by',
        'updated_by',
    ];

    protected function casts(): array
    {
        return [
            'scope_json' => 'array',
            'is_active' => 'boolean',
        ];
    }

    public function account(): BelongsTo
    {
        return $this->belongsTo(Account::class);
    }

    public function runs(): HasMany
    {
        return $this->hasMany(AgentRun::class);
    }

    public function actions(): HasMany
    {
        return $this->hasMany(AgentAction::class);
    }

    public function configVersions(): HasMany
    {
        return $this->hasMany(AgentConfigVersion::class);
    }

    public function currentConfigVersion(): BelongsTo
    {
        return $this->belongsTo(AgentConfigVersion::class, 'current_config_version_id');
    }
}
