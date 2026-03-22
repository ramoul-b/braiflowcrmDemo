<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class WorkflowTemplate extends Model
{
    use HasFactory;
    use HasUlids;

    public $incrementing = false;
    protected $keyType = 'string';

    /** @var list<string> */
    protected $fillable = [
        'account_id',
        'name',
        'description',
        'category',
        'tags',
        'type',
        'definition_json',
        'created_by',
        'is_system',
    ];

    protected function casts(): array
    {
        return [
            'tags' => 'array',
            'definition_json' => 'array',
            'is_system' => 'boolean',
        ];
    }
}
