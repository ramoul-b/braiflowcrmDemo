<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class AiRequest extends Model
{
    use HasFactory;

    protected $fillable = [
        'account_id',
        'user_id',
        'action',
        'model',
        'tokens',
        'cost_usd',
        'duration_ms',
        'status',
        'error_message',
        'request_meta',
        'response_meta',
    ];

    protected function casts(): array
    {
        return [
            'request_meta' => 'array',
            'response_meta' => 'array',
            'tokens' => 'integer',
            'cost_usd' => 'float',
        ];
    }
}
