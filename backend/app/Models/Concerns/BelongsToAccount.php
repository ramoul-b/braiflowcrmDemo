<?php

namespace App\Models\Concerns;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;

trait BelongsToAccount
{
    public static function bootBelongsToAccount(): void
    {
        static::creating(function (Model $model): void {
            $user = Auth::user();

            if ($user && empty($model->account_id)) {
                $model->account_id = $user->account_id;
            }

            if ($user && $model->isFillable('team_id') && empty($model->team_id)) {
                $model->team_id = $user->team_id;
            }

            if ($user && $model->isFillable('owner_id') && empty($model->owner_id)) {
                $model->owner_id = $user->getKey();
            }
        });

        static::addGlobalScope('account', function (Builder $builder): void {
            $user = Auth::user();

            if ($user && $user->account_id) {
                $builder->where($builder->qualifyColumn('account_id'), $user->account_id);
            }
        });
    }
}
