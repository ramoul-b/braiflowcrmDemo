<?php

namespace App\Services;

use App\Models\Invoice;
use Illuminate\Support\Facades\DB;

class InvoiceNumberingService
{
    public function nextSequence(string $accountId): int
    {
        return DB::transaction(function () use ($accountId) {
            $last = Invoice::query()
                ->where('account_id', $accountId)
                ->lockForUpdate()
                ->max('sequence_number');

            return (int) $last + 1;
        });
    }
}

