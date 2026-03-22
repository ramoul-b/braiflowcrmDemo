<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('companies', function (Blueprint $table): void {
            $table->string('it_vat_number', 32)->nullable()->after('website');
            $table->string('it_tax_code', 32)->nullable()->after('it_vat_number');
            $table->string('it_pec_email')->nullable()->after('it_tax_code');
            $table->string('it_sdi_code', 16)->nullable()->after('it_pec_email');
            $table->string('it_regime', 50)->nullable()->after('it_sdi_code');
            $table->boolean('it_split_payment')->default(false)->after('it_regime');
            $table->boolean('it_reverse_charge')->default(false)->after('it_split_payment');
            $table->boolean('it_bollo_auto')->default(false)->after('it_reverse_charge');
        });

        Schema::table('contacts', function (Blueprint $table): void {
            $table->string('it_tax_code', 32)->nullable()->after('phone');
            $table->string('it_pec_email')->nullable()->after('it_tax_code');
            $table->string('it_sdi_code', 16)->nullable()->after('it_pec_email');
        });
    }

    public function down(): void
    {
        Schema::table('companies', function (Blueprint $table): void {
            $table->dropColumn(['it_vat_number','it_tax_code','it_pec_email','it_sdi_code','it_regime','it_split_payment','it_reverse_charge','it_bollo_auto']);
        });
        Schema::table('contacts', function (Blueprint $table): void {
            $table->dropColumn(['it_tax_code','it_pec_email','it_sdi_code']);
        });
    }
};

