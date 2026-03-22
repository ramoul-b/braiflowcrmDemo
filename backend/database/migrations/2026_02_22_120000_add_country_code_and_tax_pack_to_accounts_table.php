<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('accounts', function (Blueprint $table): void {
            if (! Schema::hasColumn('accounts', 'country_code')) {
                $table->string('country_code', 2)->nullable()->after('timezone');
            }

            if (! Schema::hasColumn('accounts', 'tax_pack')) {
                $table->string('tax_pack', 32)->nullable()->after('country_code');
            }
        });
    }

    public function down(): void
    {
        Schema::table('accounts', function (Blueprint $table): void {
            if (Schema::hasColumn('accounts', 'tax_pack')) {
                $table->dropColumn('tax_pack');
            }

            if (Schema::hasColumn('accounts', 'country_code')) {
                $table->dropColumn('country_code');
            }
        });
    }
};

