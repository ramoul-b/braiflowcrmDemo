<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('workflows', function (Blueprint $table) {
            $table->string('status')->default('active')->after('type');
            $table->unsignedInteger('version')->default(1)->after('status');
        });

        DB::table('workflows')->where('active', true)->update(['status' => 'active', 'version' => 1]);
        DB::table('workflows')->where('active', false)->update(['status' => 'disabled', 'version' => 1]);
    }

    public function down(): void
    {
        Schema::table('workflows', function (Blueprint $table) {
            $table->dropColumn(['status', 'version']);
        });
    }
};
