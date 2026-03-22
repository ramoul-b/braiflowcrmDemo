<?php

namespace App\Services;

use App\Models\Quote;
use Illuminate\Support\Facades\DB;

class QuoteNumberingService
{
    public function nextNumber(string $accountId): string
    {
        $prefix = config('quotes.number_prefix', 'Q');
        $year = (int) date('Y');

        return DB::transaction(function () use ($accountId, $prefix, $year) {
            $like = $prefix . '-' . $year . '-%';

            $last = Quote::query()
                ->where('account_id', $accountId)
                ->where('number', 'like', $like)
                ->orderByDesc('number')
                ->lockForUpdate()
                ->value('number');

            $seq = 0;
            if ($last) {
                $parts = explode('-', $last);
                $seq = isset($parts[2]) ? (int) $parts[2] : 0;
            }

            $next = $seq + 1;
            $num = str_pad((string) $next, 4, '0', STR_PAD_LEFT);
            return sprintf('%s-%d-%s', $prefix, $year, $num);
        });
    }
}

