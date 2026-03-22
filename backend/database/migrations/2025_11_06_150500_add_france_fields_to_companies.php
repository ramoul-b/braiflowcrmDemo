<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('companies', function (Blueprint $table): void {
            if (! Schema::hasColumn('companies', 'fr_vat_number')) {
                $table->string('fr_vat_number', 32)->nullable()->after('country');
            }
            if (! Schema::hasColumn('companies', 'siren')) {
                $table->string('siren', 16)->nullable()->after('fr_vat_number');
            }
            if (! Schema::hasColumn('companies', 'siret')) {
                $table->string('siret', 20)->nullable()->after('siren');
            }
            if (! Schema::hasColumn('companies', 'rcs_city')) {
                $table->string('rcs_city', 120)->nullable()->after('siret');
            }
            if (! Schema::hasColumn('companies', 'ape')) {
                $table->string('ape', 16)->nullable()->after('rcs_city');
            }
        });
    }

    public function down(): void
    {
        Schema::table('companies', function (Blueprint $table): void {
            foreach (['fr_vat_number','siren','siret','rcs_city','ape'] as $col) {
                if (Schema::hasColumn('companies', $col)) $table->dropColumn($col);
            }
        });
    }
};

