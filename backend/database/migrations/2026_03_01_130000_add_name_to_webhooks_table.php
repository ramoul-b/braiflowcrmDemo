<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('webhooks', function (Blueprint $table): void {
            if (! Schema::hasColumn('webhooks', 'name')) {
                $table->string('name', 120)->nullable()->after('account_id');
            }
        });
    }

    public function down(): void
    {
        Schema::table('webhooks', function (Blueprint $table): void {
            if (Schema::hasColumn('webhooks', 'name')) {
                $table->dropColumn('name');
            }
        });
    }
};

