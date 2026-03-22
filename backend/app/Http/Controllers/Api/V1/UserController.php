<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Services\Api\ApiService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;

class UserController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $accountId = $request->user()->account_id;
        $q = (string) $request->query('q', '');
        $perPage = max(1, min((int) $request->query('per_page', 20), 100));

        $query = User::query()->where('account_id', $accountId);
        if ($q !== '') {
            $query->where(function ($w) use ($q) {
                $w->where('name', 'like', "%{$q}%")
                  ->orWhere('email', 'like', "%{$q}%");
            });
        }

        $users = $query->orderBy('name')->paginate($perPage);

        return ApiService::response([
            'message' => __('messages.users.retrieved'),
            'data' => [
                'data' => $users->through(fn (User $u) => [
                    'id' => $u->id,
                    'name' => $u->name,
                    'email' => $u->email,
                    'team_id' => $u->team_id,
                ])->items(),
                'meta' => [
                    'current_page' => $users->currentPage(),
                    'per_page' => $users->perPage(),
                    'total' => $users->total(),
                ],
            ],
        ]);
    }

    public function store(Request $request): JsonResponse
    {
        $accountId = $request->user()->account_id;

        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255', Rule::unique('users', 'email')],
            'password' => ['nullable', 'string', 'min:8'],
        ]);

        $user = new User();
        $user->name = $data['name'];
        $user->email = $data['email'];
        $user->account_id = $accountId;
        // Default: no team assignment here; team attachment handled by addMember endpoint
        if (! empty($data['password'])) {
            $user->password = Hash::make($data['password']);
        } else {
            // Generate a strong random password if not provided
            $user->password = Hash::make(bin2hex(random_bytes(8)));
        }
        $user->save();

        return ApiService::response([
            'message' => __('messages.users.created'),
            'data' => [
                'id' => $user->id,
                'name' => $user->name,
                'email' => $user->email,
                'team_id' => $user->team_id,
            ],
        ], 201);
    }

    /**
     * Lightweight directory: list account users by name/email for autocomplete.
     */
    public function directory(Request $request): JsonResponse
    {
        $accountId = $request->user()->account_id;
        $q = (string) $request->query('q', '');
        $perPage = max(1, min((int) $request->query('per_page', 10), 50));

        $query = User::query()->where('account_id', $accountId);
        if ($q !== '') {
            $query->where(function ($w) use ($q) {
                $w->where('name', 'like', "%{$q}%")
                  ->orWhere('email', 'like', "%{$q}%");
            });
        }

        $users = $query->orderBy('name')->limit($perPage)->get(['id','name','email','team_id']);

        return ApiService::response([
            'message' => __('messages.users.retrieved'),
            'data' => [
                'data' => $users->map(fn (User $u) => [
                    'id' => $u->id,
                    'name' => $u->name,
                    'email' => $u->email,
                    'team_id' => $u->team_id,
                ])->values()->all(),
            ],
        ]);
    }
}
