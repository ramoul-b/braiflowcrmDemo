<?php

namespace App\Models;

use App\Models\Concerns\BelongsToAccount;
use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Lead extends Model
{
    use BelongsToAccount;
    use HasFactory;
    use HasUlids;

    public const STATUSES = ['new', 'contacted', 'qualified', 'disqualified'];

    public $incrementing = false;

    protected $keyType = 'string';

    /**
     * @var list<string>
     */
    protected $fillable = [
        'account_id',
        'team_id',
        'owner_id',
        'name',
        'status',
        'source',
        'score',
        'amount',
        'currency',
        'expected_close_date',
        'custom_fields',
    ];

    protected function casts(): array
    {
        return [
            'expected_close_date' => 'date',
            'custom_fields' => 'array',
            'amount' => 'decimal:2',
        ];
    }

    public function account(): BelongsTo
    {
        return $this->belongsTo(Account::class);
    }

    public function team(): BelongsTo
    {
        return $this->belongsTo(Team::class);
    }

    public function owner(): BelongsTo
    {
        return $this->belongsTo(User::class, 'owner_id');
    }
}
