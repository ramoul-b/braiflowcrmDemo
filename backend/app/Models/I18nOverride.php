<?php

namespace App\Models;

use App\Models\Concerns\BelongsToAccount;
use Illuminate\Database\Eloquent\Model;

class I18nOverride extends Model
{
    use BelongsToAccount;

    protected $table = 'i18n_overrides';

    protected $fillable = [
        'account_id',
        'locale',
        'key',
        'value',
    ];
}

