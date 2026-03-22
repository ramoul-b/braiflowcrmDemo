<?php

namespace App\Services\Api\V1\Auth;

use App\Actions\Tenant\SyncAccountRoles;
use App\Http\Requests\Auth\RegisterRequest;
use App\Models\Account;
use App\Models\Team;
use App\Models\User;
use Illuminate\Auth\Events\Registered;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Spatie\Permission\PermissionRegistrar;

class RegistrationService
{
    public function __construct(
        private readonly SyncAccountRoles $syncAccountRoles,
        private readonly PermissionRegistrar $permissionRegistrar,
    ) {
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    public function register(array $data): array
    {
        [$user, $account, $team] = DB::transaction(function () use ($data) {
            $country = strtoupper((string) ($data['country_code'] ?? ''));
            $taxPack = match ($country) {
                'FR' => 'france',
                'IT' => 'italy',
                default => (strtolower((string) ($data['locale'] ?? '')) === 'it' ? 'italy' : 'france'),
            };

            $account = Account::create([
                'name' => $data['company_name'],
                'locale' => $data['locale'] ?? config('app.locale'),
                'currency' => strtoupper($data['currency'] ?? 'EUR'),
                'timezone' => $data['timezone'] ?? config('app.timezone'),
                'country_code' => $country ?: null,
                'tax_pack' => $taxPack,
                'plan' => 'standard',
                'features' => ['packs' => ['base', $taxPack]],
            ]);

            $team = Team::create([
                'account_id' => $account->id,
                'name' => $data['team_name'] ?? 'Général',
                'is_default' => true,
            ]);

            $user = User::create([
                'name' => $data['name'],
                'email' => $data['email'],
                'password' => Hash::make($data['password']),
                'account_id' => $account->id,
                'team_id' => $team->id,
            ]);

            return [$user, $account, $team];
        });

        ($this->syncAccountRoles)($account, $team);

        $this->permissionRegistrar->setPermissionsTeamId($team->id);
        $user->assignRole('owner');
        $this->permissionRegistrar->setPermissionsTeamId(null);

        // Do not block signup if email verification transport is unavailable.
        try {
            event(new Registered($user));
        } catch (\Throwable $e) {
            Log::warning('auth.register.verification_email_failed', [
                'user_id' => $user->id,
                'email' => $user->email,
                'error' => $e->getMessage(),
            ]);
        }
        $user->load(['account', 'team:id,name', 'roles:id,name']);
        $token = $user->createToken('api');

        return [
            'token' => $token,
            'user' => $user,
        ];
    }
}
