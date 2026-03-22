<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Services\Api\ApiService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\StreamedResponse;

class AdminAuditController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $user = $request->user();
        $q = (string) $request->query('q', '');
        $module = (string) $request->query('module', '');
        $actorId = (string) $request->query('user_id', '');
        $from = (string) $request->query('from', '');
        $to = (string) $request->query('to', '');
        $perPage = max(1, min((int) $request->query('per_page', 20), 100));

        $query = AuditLog::query()->where('account_id', $user?->account_id);
        if ($module !== '') $query->where('module', $module);
        if ($actorId !== '') $query->where('actor_id', $actorId);
        if ($from !== '') $query->where('created_at', '>=', $from);
        if ($to !== '') $query->where('created_at', '<=', $to);
        if ($q !== '') {
            $query->where(function ($w) use ($q) {
                $w->where('action', 'like', "%{$q}%")
                  ->orWhere('ua', 'like', "%{$q}%")
                  ->orWhere('ip', 'like', "%{$q}%")
                  ->orWhere('target_id', 'like', "%{$q}%");
            });
        }
        $query->orderByDesc('created_at');
        $logs = $query->paginate($perPage, ['*']);

        return ApiService::response([
            'message' => 'Audit logs',
            'data' => [
                'data' => $logs->items(),
                'meta' => [
                    'current_page' => $logs->currentPage(),
                    'per_page' => $logs->perPage(),
                    'total' => $logs->total(),
                ],
            ],
        ]);
    }

    public function export(Request $request): StreamedResponse
    {
        $user = $request->user();
        $q = (string) $request->query('q', '');
        $module = (string) $request->query('module', '');
        $actorId = (string) $request->query('user_id', '');
        $from = (string) $request->query('from', '');
        $to = (string) $request->query('to', '');

        $query = AuditLog::query()->where('account_id', $user?->account_id)->orderByDesc('created_at');
        if ($module !== '') $query->where('module', $module);
        if ($actorId !== '') $query->where('actor_id', $actorId);
        if ($from !== '') $query->where('created_at', '>=', $from);
        if ($to !== '') $query->where('created_at', '<=', $to);
        if ($q !== '') {
            $query->where(function ($w) use ($q) {
                $w->where('action', 'like', "%{$q}%")
                  ->orWhere('ua', 'like', "%{$q}%")
                  ->orWhere('ip', 'like', "%{$q}%")
                  ->orWhere('target_id', 'like', "%{$q}%");
            });
        }

        $headers = [
            'Content-Type' => 'text/csv',
            'Content-Disposition' => 'attachment; filename="audit_logs.csv"',
        ];

        $callback = static function () use ($query): void {
            $out = fopen('php://output', 'w');
            fputcsv($out, ['created_at','module','action','actor_id','team_id','target_id','ip','ua']);
            $query->chunk(500, function ($rows) use ($out) {
                foreach ($rows as $row) {
                    fputcsv($out, [
                        (string) $row->created_at,
                        $row->module,
                        $row->action,
                        $row->actor_id,
                        $row->team_id,
                        $row->target_id,
                        $row->ip,
                        $row->ua,
                    ]);
                }
            });
            fclose($out);
        };

        return response()->stream($callback, 200, $headers);
    }
}
