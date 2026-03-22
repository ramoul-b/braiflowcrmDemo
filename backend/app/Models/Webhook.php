<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Webhook extends Model
{
    use HasFactory;
    use HasUlids;

    public $incrementing = false;
    protected $keyType = 'string';

    protected $fillable = [
        'account_id','name','url','secret','headers_json','events_json','ip_allowlist_json','active','last_delivery_at',
    ];

    protected function casts(): array
    {
        return [
            'headers_json' => 'array',
            'events_json' => 'array',
            'ip_allowlist_json' => 'array',
            'active' => 'boolean',
            'last_delivery_at' => 'datetime',
        ];
    }
}
