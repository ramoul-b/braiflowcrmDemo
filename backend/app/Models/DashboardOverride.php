<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class DashboardOverride extends Model
{
    use HasFactory;

    protected $fillable = [
        'account_id',
        'user_id',
        'hidden_keys',
        'order_keys',
        'template_version',
    ];

    /**
     * @return array<string,string>
     */
    protected function casts(): array
    {
        return [
            'hidden_keys' => 'array',
            'order_keys' => 'array',
            'template_version' => 'integer',
        ];
    }

    public function account(): BelongsTo
    {
        return $this->belongsTo(Account::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
