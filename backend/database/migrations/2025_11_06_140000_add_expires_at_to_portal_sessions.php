<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('portal_sessions', function (Blueprint $table): void {
            if (! Schema::hasColumn('portal_sessions', 'expires_at')) {
                $table->timestamp('expires_at')->nullable()->after('last_used_at');
                $table->index('expires_at');
            }
        });
    }

    public function down(): void
    {
        Schema::table('portal_sessions', function (Blueprint $table): void {
            if (Schema::hasColumn('portal_sessions', 'expires_at')) {
                $table->dropIndex(['expires_at']);
                $table->dropColumn('expires_at');
            }
        });
    }
};

