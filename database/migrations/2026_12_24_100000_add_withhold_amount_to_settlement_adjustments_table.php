<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Withhold a DO takes from a JV (amount stays the adjusted part, as before).
     */
    public function up(): void
    {
        Schema::table('settlement_adjustments', function (Blueprint $table) {
            $table->decimal('withhold_amount', 20, 2)->default(0)->after('amount');
        });
    }

    public function down(): void
    {
        Schema::table('settlement_adjustments', function (Blueprint $table) {
            $table->dropColumn('withhold_amount');
        });
    }
};
