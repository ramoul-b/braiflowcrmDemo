<?php

namespace App\Models\Portal;

use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class PortalInvite extends Model
{
    use HasFactory;
    use HasUlids;

    public $incrementing = false;
    protected $keyType = 'string';
    protected $table = 'portal_invites';
    protected $fillable = ['account_id','contact_id','token','expires_at'];
    protected $casts = [
        'expires_at' => 'datetime',
    ];
}

