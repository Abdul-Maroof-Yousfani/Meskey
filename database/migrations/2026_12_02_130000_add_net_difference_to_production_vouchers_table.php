<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('production_vouchers', function (Blueprint $table) {
            // Total Input - Total Output (KG)
            $table->decimal('net_difference', 15, 2)->nullable()->after('net_total_output');
        });

        // Existing vouchers
        DB::statement('
            UPDATE production_vouchers
            SET net_difference = ROUND(COALESCE(net_total_input, 0) - COALESCE(net_total_output, 0), 2)
            WHERE net_total_input IS NOT NULL OR net_total_output IS NOT NULL
        ');
    }

    public function down(): void
    {
        Schema::table('production_vouchers', function (Blueprint $table) {
            $table->dropColumn('net_difference');
        });
    }
};
