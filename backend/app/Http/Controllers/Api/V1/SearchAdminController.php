<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Services\Api\ApiService;
use App\Models\AuditLog;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Artisan;

class SearchAdminController extends Controller
{
    public function reindex(Request $request): JsonResponse
    {
        $data = $request->validate([
            'types' => ['array'],
            'types.*' => ['string', 'in:contacts,leads,companies,deals'],
            'host' => ['nullable', 'string'],
        ]);

        $types = $data['types'] ?? [];
        $host = $data['host'] ?? null;

        $options = [];
        if (! empty($types)) {
            // Pass multiple --index options
            $options['--index'] = $types;
        }
        if (! empty($host)) {
            $options['--host'] = $host;
        }

        Artisan::call('search:reindex', $options);

        // Audit
        try {
            /** @var \App\Models\User $actor */ $actor = $request->user();
            AuditLog::create([
                'account_id' => $actor->account_id,
                'team_id' => $actor->team_id,
                'actor_id' => $actor->id,
                'module' => 'ops',
                'action' => 'search_reindex',
                'target_id' => null,
                'ip' => $request->ip(),
                'ua' => (string) $request->userAgent(),
                'diff_json' => $options,
            ]);
        } catch (\Throwable) {}

        return ApiService::response([
            'message' => 'Reindex started',
        ], 202);
    }
}
