<?php

namespace App\Models;

use App\Models\Concerns\BelongsToAccount;
use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Tax extends Model
{
    use BelongsToAccount;
    use HasFactory;
    use HasUlids;

    public $incrementing = false;
    protected $keyType = 'string';

    protected $fillable = ['account_id', 'name', 'code', 'rate', 'active'];

    protected function casts(): array
    {
        return [
            'rate' => 'decimal:2',
            'active' => 'boolean',
        ];
    }
}

