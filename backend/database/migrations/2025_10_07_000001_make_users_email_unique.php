<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
 

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            // Ensure 'account_id' still has an index for its FK before dropping the composite unique
            $table->index('account_id');
            // Enforce global uniqueness on email
            $table->unique('email');
            // Now drop the previous per-account unique constraint
            $table->dropUnique('users_account_id_email_unique');
        });
    }

    public function down(): void
    {
        // Revert global unique on email, restore per-account unique.
        // Do NOT drop the account_id index if it's used by a foreign key (MySQL error 1553).
        Schema::table('users', function (Blueprint $table) {
            $table->dropUnique('users_email_unique');
            $table->unique(['account_id', 'email']);
        });

        // If a standalone index was created and is not tied to an FK, we could drop it.
        // Safely attempt and ignore FK-related errors.
        try {
            Schema::table('users', function (Blueprint $table) {
                $table->dropIndex('users_account_id_index');
            });
        } catch (\Throwable $e) {
            if (! str_contains($e->getMessage(), '1553') && ! str_contains($e->getMessage(), 'foreign key constraint')) {
                throw $e;
            }
        }
    }
};
