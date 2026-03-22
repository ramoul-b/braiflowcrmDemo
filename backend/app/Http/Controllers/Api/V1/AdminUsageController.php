<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\Company;
use App\Models\Contact;
use App\Models\Invoice;
use App\Models\Payment;
use App\Models\Quote;
use App\Services\Api\ApiService;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class AdminUsageController extends Controller
{
    public function usage(Request $request): JsonResponse
    {
        $acc = $request->user()->account_id;
        $d30 = Carbon::today()->subDays(30);
        $d90 = Carbon::today()->subDays(90);

        $counts = [
            'contacts_30d' => Contact::query()->where('account_id', $acc)->where('created_at', '>=', $d30)->count(),
            'contacts_90d' => Contact::query()->where('account_id', $acc)->where('created_at', '>=', $d90)->count(),
            'companies_30d' => Company::query()->where('account_id', $acc)->where('created_at', '>=', $d30)->count(),
            'companies_90d' => Company::query()->where('account_id', $acc)->where('created_at', '>=', $d90)->count(),
            'quotes_30d' => Quote::query()->where('account_id', $acc)->where('created_at', '>=', $d30)->count(),
            'quotes_90d' => Quote::query()->where('account_id', $acc)->where('created_at', '>=', $d90)->count(),
            'invoices_30d' => Invoice::query()->where('account_id', $acc)->where('created_at', '>=', $d30)->count(),
            'invoices_90d' => Invoice::query()->where('account_id', $acc)->where('created_at', '>=', $d90)->count(),
            'payments_30d' => Payment::query()->where('account_id', $acc)->where('created_at', '>=', $d30)->count(),
            'payments_90d' => Payment::query()->where('account_id', $acc)->where('created_at', '>=', $d90)->count(),
        ];

        // Storage usage (best effort): sum sizes of PDFs referenced by quotes/invoices
        $bytes = 0;
        Quote::query()->where('account_id', $acc)->whereNotNull('pdf_path')->select('pdf_path')->chunk(500, function ($rows) use (&$bytes) {
            foreach ($rows as $r) {
                $path = (string) $r->pdf_path;
                if ($path) {
                    if (Storage::disk('public')->exists($path)) {
                        $bytes += (int) Storage::disk('public')->size($path);
                    } elseif (Storage::disk('local')->exists($path)) {
                        $bytes += (int) Storage::disk('local')->size($path);
                    }
                }
            }
        });
        Invoice::query()->where('account_id', $acc)->whereNotNull('pdf_path')->select('pdf_path')->chunk(500, function ($rows) use (&$bytes) {
            foreach ($rows as $r) {
                $path = (string) $r->pdf_path;
                if ($path) {
                    if (Storage::disk('public')->exists($path)) {
                        $bytes += (int) Storage::disk('public')->size($path);
                    } elseif (Storage::disk('local')->exists($path)) {
                        $bytes += (int) Storage::disk('local')->size($path);
                    }
                }
            }
        });

        $payload = [
            'counts' => $counts,
            'storage' => [ 'pdf_bytes' => $bytes ],
        ];

        return ApiService::response(['message' => 'Usage', 'data' => $payload]);
    }
}

