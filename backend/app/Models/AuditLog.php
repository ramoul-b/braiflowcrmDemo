<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class AuditLog extends Model
{
    use HasFactory;

    protected $fillable = [
        'account_id',
        'team_id',
        'user_id',
        'actor_id',
        'module',
        'action',
        'target_id',
        'ip',
        'ua',
        'diff_json',
        'subject_type',
        'subject_id',
        'properties',
    ];

    protected function casts(): array
    {
        return [
            'properties' => 'array',
            'diff_json' => 'array',
        ];
    }
}
