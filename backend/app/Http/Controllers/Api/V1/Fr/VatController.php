<?php

namespace App\Http\Controllers\Api\V1\Fr;

use App\Http\Controllers\Controller;
use App\Models\InvoiceLine;
use App\Services\Api\ApiService;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class VatController extends Controller
{
    /**
     * GET /api/v1/fr/reports/tva?period=YYYY-MM
     */
    public function tva(Request $request): JsonResponse
    {
        $user = $request->user();
        $accountId = $user->account_id;
        $period = (string) $request->query('period', Carbon::now()->format('Y-m'));
        if (! preg_match('/^\d{4}-\d{2}$/', $period)) {
            return ApiService::response(['message' => 'Invalid period (expected YYYY-MM)'], 422);
        }

        $start = Carbon::createFromFormat('Y-m-d', $period.'-01')->startOfMonth();
        $end = (clone $start)->endOfMonth();

        $rows = InvoiceLine::query()
            ->join('invoices', 'invoice_lines.invoice_id', '=', 'invoices.id')
            ->where('invoices.account_id', $accountId)
            ->whereBetween('invoices.issue_date', [$start->toDateString(), $end->toDateString()])
            ->get(['invoice_lines.qty','invoice_lines.unit_price','invoice_lines.tax_rate','invoices.currency']);

        $byRate = [];
        $currency = $user->account?->currency ?? 'EUR';
        foreach ($rows as $r) {
            $rate = (float) ($r->tax_rate ?? 0);
            $base = (float) $r->qty * (float) $r->unit_price;
            $tax = round($base * max(0.0, $rate) / 100.0, 2);
            if (! isset($byRate[$rate])) {
                $byRate[$rate] = ['base' => 0.0, 'tax' => 0.0, 'count' => 0];
            }
            $byRate[$rate]['base'] += $base;
            $byRate[$rate]['tax'] += $tax;
            $byRate[$rate]['count']++;
        }

        ksort($byRate, SORT_NUMERIC);
        $items = [];
        $totalBase = 0.0; $totalTax = 0.0;
        foreach ($byRate as $rate => $agg) {
            $items[] = [
                'rate' => (float) $rate,
                'base' => round($agg['base'], 2),
                'tax' => round($agg['tax'], 2),
                'count' => $agg['count'],
            ];
            $totalBase += $agg['base'];
            $totalTax += $agg['tax'];
        }

        return ApiService::response(['message' => 'FR VAT report', 'data' => [
            'period' => $period,
            'currency' => $currency,
            'items' => $items,
            'totals' => [ 'base' => round($totalBase, 2), 'tax' => round($totalTax, 2), 'ttc' => round($totalBase + $totalTax, 2) ],
        ]]);
    }

    /**
     * GET /api/v1/fr/reports/tva/export?period=YYYY-MM
     */
    public function export(Request $request)
    {
        $user = $request->user();
        $accountId = $user->account_id;
        $period = (string) $request->query('period', \Carbon\Carbon::now()->format('Y-m'));
        if (! preg_match('/^\d{4}-\d{2}$/', $period)) {
            return ApiService::response(['message' => 'Invalid period (expected YYYY-MM)'], 422);
        }

        $start = \Carbon\Carbon::createFromFormat('Y-m-d', $period.'-01')->startOfMonth();
        $end = (clone $start)->endOfMonth();

        $rows = \App\Models\InvoiceLine::query()
            ->join('invoices', 'invoice_lines.invoice_id', '=', 'invoices.id')
            ->where('invoices.account_id', $accountId)
            ->whereBetween('invoices.issue_date', [$start->toDateString(), $end->toDateString()])
            ->get(['invoice_lines.qty','invoice_lines.unit_price','invoice_lines.tax_rate','invoices.currency']);

        // Aggregate
        $byRate = [];
        foreach ($rows as $r) {
            $rate = (float) ($r->tax_rate ?? 0);
            $base = (float) $r->qty * (float) $r->unit_price;
            $tax = round($base * max(0.0, $rate) / 100.0, 2);
            if (! isset($byRate[$rate])) $byRate[$rate] = ['base' => 0.0, 'tax' => 0.0, 'count' => 0, 'currency' => $r->currency];
            $byRate[$rate]['base'] += $base; $byRate[$rate]['tax'] += $tax; $byRate[$rate]['count']++;
        }
        ksort($byRate, SORT_NUMERIC);

        // Build CSV
        $out = fopen('php://temp', 'w+');
        fputcsv($out, ['rate','base','tax','count','currency','period']);
        foreach ($byRate as $rate => $agg) {
            fputcsv($out, [
                number_format((float) $rate, 2, '.', ''),
                number_format((float) $agg['base'], 2, '.', ''),
                number_format((float) $agg['tax'], 2, '.', ''),
                (int) $agg['count'],
                (string) $agg['currency'],
                $period,
            ]);
        }
        rewind($out);
        $csv = stream_get_contents($out) ?: '';
        fclose($out);

        $filename = sprintf('tva_fr_%s.csv', str_replace([':','/','\\'], '-', $period));
        return response($csv, 200, [
            'Content-Type' => 'text/csv; charset=UTF-8',
            'Content-Disposition' => 'attachment; filename="'.$filename.'"',
        ]);
    }
}
