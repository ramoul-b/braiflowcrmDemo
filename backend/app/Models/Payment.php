<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Payment extends Model
{
    use HasFactory;
    use HasUlids;

    public $incrementing = false;
    protected $keyType = 'string';

    /**
     * @var list<string>
     */
    protected $fillable = [
        'account_id', 'team_id', 'invoice_id', 'amount', 'method', 'paid_at', 'notes',
    ];

    protected function casts(): array
    {
        return [
            'amount' => 'decimal:2',
            'paid_at' => 'date',
        ];
    }

    public function invoice(): BelongsTo
    {
        return $this->belongsTo(Invoice::class);
    }

    protected static function booted(): void
    {
        $bump = function (self $model): void {
            try {
                $acc = (string) $model->account_id;
                $team = (string) $model->team_id;
                \Cache::increment('rep:ver:acc:'.$acc);
                if ($team) { \Cache::increment('rep:ver:team:'.$team); }
            } catch (\Throwable $e) {
                // ignore cache errors
            }
        };
        static::saved($bump);
        static::deleted($bump);
    }
}
