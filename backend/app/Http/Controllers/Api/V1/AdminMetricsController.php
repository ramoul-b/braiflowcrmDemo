<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\Invoice;
use App\Models\Payment;
use App\Models\Quote;
use App\Models\Team;
use App\Models\User;
use App\Services\Api\ApiService;
use App\Services\License\LicenseService;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class AdminMetricsController extends Controller
{
    public function __construct(private readonly LicenseService $license)
    {
    }

    public function metrics(Request $request): JsonResponse
    {
        $user = $request->user();
        $accountId = $user?->account_id;
        $since = Carbon::today()->subDays(30);

        $users = User::query()->where('account_id', $accountId)->count();
        $teams = Team::query()->where('account_id', $accountId)->count();

        $quotes30 = Quote::query()->where('account_id', $accountId)->where('created_at', '>=', $since)->count();
        $invoices30 = Invoice::query()->where('account_id', $accountId)->where('created_at', '>=', $since)->count();

        $revenue30 = (float) Payment::query()
            ->where('account_id', $accountId)
            ->whereNotNull('paid_at')
            ->where('paid_at', '>=', $since->toDateString())
            ->sum('amount');

        $overdue = Invoice::query()
            ->where('account_id', $accountId)
            ->whereNotNull('due_date')
            ->where('due_date', '<', Carbon::today()->toDateString())
            ->where(function ($q) {
                $q->whereNull('balance_due')->orWhere('balance_due', '>', 0);
            })
            ->count();

        $license = [
            'required' => $this->license->isRequired(),
            'status' => $this->license->status(),
        ];

        $payload = [
            'users' => $users,
            'teams' => $teams,
            'quotes_30d' => $quotes30,
            'invoices_30d' => $invoices30,
            'revenue_30d' => $revenue30,
            'overdue_invoices' => $overdue,
            'license' => $license,
            'currency' => $user?->account?->currency ?? 'EUR',
        ];

        return ApiService::response(['message' => 'Admin metrics', 'data' => $payload]);
    }
}

