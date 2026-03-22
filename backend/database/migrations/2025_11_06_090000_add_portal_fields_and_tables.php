<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('contacts', function (Blueprint $table): void {
            if (! Schema::hasColumn('contacts', 'portal_enabled')) {
                $table->boolean('portal_enabled')->default(false)->after('owner_id');
            }
            if (! Schema::hasColumn('contacts', 'portal_last_login_at')) {
                $table->timestamp('portal_last_login_at')->nullable()->after('portal_enabled');
            }
            if (! Schema::hasColumn('contacts', 'consent_email')) {
                $table->boolean('consent_email')->default(false)->after('portal_last_login_at');
            }
        });

        Schema::create('portal_invites', function (Blueprint $table): void {
            $table->ulid('id')->primary();
            $table->string('account_id');
            $table->string('contact_id');
            $table->string('token')->unique();
            $table->timestamp('expires_at');
            $table->timestamps();
            $table->index(['account_id','contact_id']);
        });

        Schema::create('portal_sessions', function (Blueprint $table): void {
            $table->ulid('id')->primary();
            $table->string('account_id');
            $table->string('contact_id');
            $table->string('ip', 64)->nullable();
            $table->string('user_agent', 255)->nullable();
            $table->timestamp('last_used_at')->nullable();
            $table->timestamps();
            $table->index(['account_id','contact_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('portal_sessions');
        Schema::dropIfExists('portal_invites');
        Schema::table('contacts', function (Blueprint $table): void {
            if (Schema::hasColumn('contacts', 'consent_email')) $table->dropColumn('consent_email');
            if (Schema::hasColumn('contacts', 'portal_last_login_at')) $table->dropColumn('portal_last_login_at');
            if (Schema::hasColumn('contacts', 'portal_enabled')) $table->dropColumn('portal_enabled');
        });
    }
};

