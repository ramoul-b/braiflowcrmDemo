<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropUnique('users_email_unique');

            $table->foreignUlid('account_id')
                ->nullable()
                ->after('id')
                ->constrained()
                ->cascadeOnDelete();

            $table->foreignUlid('team_id')
                ->nullable()
                ->after('account_id')
                ->constrained()
                ->nullOnDelete();

            $table->unique(['account_id', 'email']);
            $table->index('team_id');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropUnique('users_account_id_email_unique');
            $table->dropConstrainedForeignId('team_id');
            $table->dropConstrainedForeignId('account_id');
            $table->unique('email');
        });
    }
};
