<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Services\Api\ApiService;
use Illuminate\Contracts\Database\Query\Builder as QueryBuilder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class AdminSessionsController extends Controller
{
    public function index(Request $request, User $user): JsonResponse
    {
        $actor = $request->user();
        abort_unless($actor && $actor->can('roles.manage') && $actor->account_id === $user->account_id, 403);

        $sessions = [];
        if (Schema::hasTable('sessions')) {
            /** @var QueryBuilder $q */
            $q = DB::table('sessions')->where('user_id', (string) $user->id)->orderByDesc('last_activity');
            $sessions = $q->limit(100)->get(['id','ip_address','user_agent','last_activity'])->map(function ($row) {
                return [
                    'id' => $row->id,
                    'ip' => $row->ip_address,
                    'ua' => $row->user_agent,
                    'last_activity' => $row->last_activity,
                ];
            })->all();
        }

        return ApiService::response(['message' => 'User sessions', 'data' => ['data' => $sessions]]);
    }

    public function destroy(Request $request, User $user, string $sessionId): JsonResponse
    {
        $actor = $request->user();
        abort_unless($actor && $actor->can('roles.manage') && $actor->account_id === $user->account_id, 403);

        if (! Schema::hasTable('sessions')) {
            return ApiService::response(['message' => 'No session store'], 404);
        }

        $deleted = DB::table('sessions')->where('id', $sessionId)->where('user_id', (string) $user->id)->delete();
        return ApiService::response(['message' => $deleted ? 'Session revoked' : 'Session not found'], $deleted ? 200 : 404);
    }
}

