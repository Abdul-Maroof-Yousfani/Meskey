<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Fumigation company ke rates: har rate ek date range (start - end) ke liye.
     */
    public function up(): void
    {
        if (Schema::hasTable('fumigation_company_rates')) {
            return;
        }

        Schema::create('fumigation_company_rates', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('fumigation_company_id');
            $table->date('start_date');
            $table->date('end_date');
            $table->decimal('rate', 15, 2);
            $table->timestamps();

            $table->foreign('fumigation_company_id')->references('id')->on('fumigation_companies')->onDelete('cascade');
            $table->index(['fumigation_company_id', 'start_date', 'end_date'], 'fc_rates_company_dates_index');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('fumigation_company_rates');
    }
};
