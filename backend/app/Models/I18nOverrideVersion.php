<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class I18nOverrideVersion extends Model
{
    protected $table = 'i18n_override_versions';

    protected $fillable = [
        'account_id', 'locale', 'version', 'items_json', 'published_at', 'created_by',
    ];

    protected function casts(): array
    {
        return [
            'published_at' => 'datetime',
        ];
    }
}

