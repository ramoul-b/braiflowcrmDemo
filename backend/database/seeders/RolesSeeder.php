<?php

namespace Database\Seeders;

use App\Actions\Tenant\SyncAccountRoles;
use App\Models\Account;
use Illuminate\Database\Seeder;

class RolesSeeder extends Seeder
{
    public function run(): void
    {
        $syncAccountRoles = app(SyncAccountRoles::class);

        Account::query()->with('teams')->get()->each(
            fn (Account $account) => $syncAccountRoles($account)
        );
    }
}
