<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Inspection rate of an inspection company per main (parent) commodity, PKR, accrued once on every Export DO
 * (App\Services\Export\ExportLedgerService). Safe to re-run.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('inspection_company_rates')) {
            return;
        }

        Schema::create('inspection_company_rates', function (Blueprint $table) {
            // The server's default engine can be MyISAM (no transactions, no foreign keys): force InnoDB
            $table->engine = 'InnoDB';
            $table->id();
            $table->foreignId('inspection_company_id')->constrained('inspection_companies')->cascadeOnDelete();
            $table->foreignId('product_id')->constrained('products'); // parent commodity
            $table->decimal('rate', 15, 2);
            $table->timestamps();

            $table->unique(['inspection_company_id', 'product_id'], 'inspection_company_rates_company_product_unique');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('inspection_company_rates');
    }
};
