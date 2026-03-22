<?php

namespace App\Models;

use App\Models\Concerns\BelongsToAccount;
use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

class Company extends Model
{
    use BelongsToAccount;
    use HasFactory;
    use HasUlids;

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
        'domain',
        'website',
        'sector',
        'city',
        'region',
        'country',
        'notes',
        'custom_fields',
        // Italy pack
        'it_vat_number',
        'it_tax_code',
        'it_pec_email',
        'it_sdi_code',
        'it_regime',
        'it_split_payment',
        'it_reverse_charge',
        'it_bollo_auto',
        // France pack
        'fr_vat_number',
        'siren',
        'siret',
        'rcs_city',
        'ape',
    ];

    protected function casts(): array
    {
        return [
            'custom_fields' => 'array',
            'it_split_payment' => 'boolean',
            'it_reverse_charge' => 'boolean',
            'it_bollo_auto' => 'boolean',
        ];
    }

    public function contacts(): BelongsToMany
    {
        return $this->belongsToMany(Contact::class, 'company_contact', 'company_id', 'contact_id');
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
