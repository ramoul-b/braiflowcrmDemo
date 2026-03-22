<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('dashboard_overrides', function (Blueprint $table): void {
            $table->unsignedSmallInteger('template_version')->default(1)->after('order_keys');
        });
    }

    public function down(): void
    {
        Schema::table('dashboard_overrides', function (Blueprint $table): void {
            $table->dropColumn('template_version');
        });
    }
};
