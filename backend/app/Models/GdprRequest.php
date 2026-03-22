<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class GdprRequest extends Model
{
    use HasFactory;
    use HasUlids;

    public $incrementing = false;
    protected $keyType = 'string';
    protected $table = 'gdpr_requests';
    protected $fillable = ['account_id','contact_id','type','status','payload_json'];
    protected $casts = [
        'payload_json' => 'array',
    ];
}

