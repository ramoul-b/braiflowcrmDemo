<?php

namespace App\Services;

use App\Models\CreditNote;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

class CreditNoteNumberingService
{
    public function nextSequence(string $accountId): int
    {
        return DB::transaction(function () use ($accountId) {
            // Support both schema variants:
            //  - sequence_number (integer)
            //  - number (string, e.g. CN-123)
            if (Schema::hasColumn('credit_notes', 'sequence_number')) {
                $last = CreditNote::query()
                    ->where('account_id', $accountId)
                    ->lockForUpdate()
                    ->max('sequence_number');
                return (int) $last + 1;
            }

            // Fallback: compute from `number` by extracting digits
            $numbers = DB::table('credit_notes')
                ->where('account_id', $accountId)
                ->lockForUpdate()
                ->pluck('number')
                ->all();
            $max = 0;
            foreach ($numbers as $n) {
                $digits = preg_replace('/\D+/', '', (string) $n);
                if ($digits !== '') {
                    $max = max($max, (int) $digits);
                }
            }
            return $max + 1;
        });
    }
}
