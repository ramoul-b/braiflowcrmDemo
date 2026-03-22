<?php

namespace App\Models;

use App\Models\Concerns\BelongsToAccount;
use App\Models\Account;
use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Invoice extends Model
{
    use BelongsToAccount;
    use HasFactory;
    use HasUlids;

    public $incrementing = false;
    protected $keyType = 'string';

    protected $fillable = [
        'account_id','team_id','owner_id','quote_id',
        'company_id','contact_id',
        'status','issue_date','due_date',
        'billing_json','shipping_json','notes',
        'balance_due','total_ht','total_ttc','currency','sequence_number','pdf_path',
    ];

    protected function casts(): array
    {
        return [
            'issue_date' => 'date',
            'due_date' => 'date',
            'billing_json' => 'array',
            'shipping_json' => 'array',
            'balance_due' => 'decimal:2',
            'total_ht' => 'decimal:2',
            'total_ttc' => 'decimal:2',
        ];
    }

    public function owner(): BelongsTo
    {
        return $this->belongsTo(User::class, 'owner_id');
    }

    public function account(): BelongsTo
    {
        return $this->belongsTo(Account::class);
    }

    public function team(): BelongsTo
    {
        return $this->belongsTo(Team::class);
    }

    public function quote(): BelongsTo
    {
        return $this->belongsTo(Quote::class);
    }

    public function company(): BelongsTo
    {
        return $this->belongsTo(Company::class);
    }

    public function contact(): BelongsTo
    {
        return $this->belongsTo(Contact::class);
    }

    public function lines(): HasMany
    {
        return $this->hasMany(InvoiceLine::class);
    }

    public function payments(): HasMany
    {
        return $this->hasMany(Payment::class);
    }

    public function creditNotes(): HasMany
    {
        return $this->hasMany(CreditNote::class);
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
