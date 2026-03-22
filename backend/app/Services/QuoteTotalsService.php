<?php

namespace App\Services;

use App\Models\Quote;
use Illuminate\Support\Facades\DB;

class QuoteTotalsService
{
    public function recalc(Quote $quote): Quote
    {
        return DB::transaction(function () use ($quote) {
            $quote->load(['lines.tax']);

            $subtotal = 0.0;
            $taxTotal = 0.0;

            foreach ($quote->lines as $idx => $line) {
                $qty = (float) $line->quantity;
                $unit = (float) $line->unit_price;
                $base = $qty * $unit;

                $discount = 0.0;
                if ($line->discount_type === 'percent') {
                    $discount = max(0.0, min(100.0, (float) $line->discount_value)) * $base / 100.0;
                } elseif ($line->discount_type === 'amount') {
                    $discount = max(0.0, min((float) $line->discount_value, $base));
                }

                $net = max(0.0, $base - $discount);

                $rate = $line->tax?->rate !== null ? (float) $line->tax->rate : (float) $line->tax_rate_cache;
                $rate = max(0.0, $rate);
                $tax = round($net * $rate / 100.0, 2);
                $lineTotal = round($net + $tax, 2);

                $line->tax_rate_cache = $rate;
                $line->line_total = $lineTotal;
                $line->position = $idx;
                $line->save();

                $subtotal += $net;
                $taxTotal += $tax;
            }

            $quote->subtotal = round($subtotal, 2);
            $quote->tax_total = round($taxTotal, 2);
            $quote->total = round($quote->subtotal + $quote->tax_total, 2);
            $quote->save();

            return $quote->fresh(['lines']);
        });
    }
}

