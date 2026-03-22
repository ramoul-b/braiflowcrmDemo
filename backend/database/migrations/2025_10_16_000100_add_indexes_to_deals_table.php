<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
 

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('deals', function (Blueprint $table) {
            $table->index(['pipeline_id', 'stage_id', 'position'], 'deals_pipeline_stage_position_idx');
            $table->index(['team_id', 'owner_id'], 'deals_team_owner_idx');
        });
    }

    public function down(): void
    {
        // Drop simple index first (safe)
        try {
            Schema::table('deals', function (Blueprint $table) {
                $table->dropIndex('deals_team_owner_idx');
            });
        } catch (\Throwable $e) {
            // ignore if index already gone
        }

        // Dropping the composite index may fail on MySQL with:
        // SQLSTATE[HY000]: General error: 1553 Cannot drop index '...': needed in a foreign key constraint
        // if InnoDB chose that index to enforce the FK (eg on pipeline_id).
        // In that case, skipping is acceptable because the table will be dropped on earlier rollback.
        try {
            Schema::table('deals', function (Blueprint $table) {
                $table->dropIndex('deals_pipeline_stage_position_idx');
            });
        } catch (\Throwable $e) {
            if (! str_contains($e->getMessage(), '1553') && ! str_contains($e->getMessage(), 'foreign key constraint')) {
                throw $e;
            }
        }
    }
};
