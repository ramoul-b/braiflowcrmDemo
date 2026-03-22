<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('agent_actions', function (Blueprint $table) {
            $table->json('execution_json')->nullable()->after('error_json');
        });
    }

    public function down(): void
    {
        Schema::table('agent_actions', function (Blueprint $table) {
            $table->dropColumn('execution_json');
        });
    }
};

