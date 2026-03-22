<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('taxes', function (Blueprint $table) {
            $table->ulid('id')->primary();
            $table->foreignUlid('account_id')->constrained('accounts')->cascadeOnDelete();
            $table->string('name');
            $table->string('code');
            $table->decimal('rate', 5, 2)->default(0);
            $table->boolean('active')->default(true);
            $table->timestamps();
        });

        Schema::create('products', function (Blueprint $table) {
            $table->ulid('id')->primary();
            $table->foreignUlid('account_id')->constrained('accounts')->cascadeOnDelete();
            $table->foreignUlid('team_id')->constrained('teams')->cascadeOnDelete();
            $table->foreignId('owner_id')->constrained('users')->cascadeOnDelete();
            $table->string('sku');
            $table->string('name');
            $table->decimal('unit_price', 12, 2)->default(0);
            $table->string('currency', 3)->default('EUR');
            $table->foreignUlid('tax_id')->nullable()->constrained('taxes')->nullOnDelete();
            $table->boolean('active')->default(true);
            $table->json('custom_json')->nullable();
            $table->timestamps();

            $table->unique(['account_id', 'sku']);
        });

        Schema::create('quotes', function (Blueprint $table) {
            $table->ulid('id')->primary();
            $table->foreignUlid('account_id')->constrained('accounts')->cascadeOnDelete();
            $table->foreignUlid('team_id')->constrained('teams')->cascadeOnDelete();
            $table->foreignId('owner_id')->constrained('users')->cascadeOnDelete();
            $table->string('number');
            $table->string('status')->default('draft');
            $table->date('issue_date')->nullable();
            $table->date('due_date')->nullable();
            $table->string('currency', 3)->default('EUR');
            $table->decimal('subtotal', 12, 2)->default(0);
            $table->decimal('tax_total', 12, 2)->default(0);
            $table->decimal('total', 12, 2)->default(0);
            $table->foreignUlid('company_id')->nullable()->constrained('companies')->nullOnDelete();
            $table->foreignUlid('contact_id')->nullable()->constrained('contacts')->nullOnDelete();
            $table->json('billing_json')->nullable();
            $table->json('shipping_json')->nullable();
            $table->text('notes')->nullable();
            $table->text('terms')->nullable();
            $table->foreignUlid('deal_id')->nullable()->constrained('deals')->nullOnDelete();
            $table->json('custom_json')->nullable();
            $table->string('pdf_path')->nullable();
            $table->timestamps();

            $table->unique(['account_id', 'number']);
        });

        Schema::create('quote_lines', function (Blueprint $table) {
            $table->ulid('id')->primary();
            $table->foreignUlid('quote_id')->constrained('quotes')->cascadeOnDelete();
            $table->foreignUlid('product_id')->nullable()->constrained('products')->nullOnDelete();
            $table->string('description');
            $table->decimal('quantity', 10, 3)->default(1);
            $table->decimal('unit_price', 12, 2)->default(0);
            $table->string('discount_type')->default('none'); // none|amount|percent
            $table->decimal('discount_value', 12, 2)->default(0);
            $table->foreignUlid('tax_id')->nullable()->constrained('taxes')->nullOnDelete();
            $table->decimal('tax_rate_cache', 5, 2)->default(0);
            $table->decimal('line_total', 12, 2)->default(0);
            $table->unsignedInteger('position')->default(0);
            $table->timestamps();

            $table->index(['quote_id', 'position']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('quote_lines');
        Schema::dropIfExists('quotes');
        Schema::dropIfExists('products');
        Schema::dropIfExists('taxes');
    }
};

