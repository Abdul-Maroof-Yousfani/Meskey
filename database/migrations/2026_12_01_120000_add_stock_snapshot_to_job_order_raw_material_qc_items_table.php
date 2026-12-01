<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('job_order_raw_material_qc_items', function (Blueprint $table) {
            // Stock (kgs) at the time the QC was saved
            if (!Schema::hasColumn('job_order_raw_material_qc_items', 'commodity_stock')) {
                $table->decimal('commodity_stock', 15, 2)->nullable()->after('suggested_quantity');
            }
            if (!Schema::hasColumn('job_order_raw_material_qc_items', 'location_stock')) {
                $table->decimal('location_stock', 15, 2)->nullable()->after('commodity_stock');
            }
        });
    }

    public function down(): void
    {
        Schema::table('job_order_raw_material_qc_items', function (Blueprint $table) {
            $table->dropColumn(['commodity_stock', 'location_stock']);
        });
    }
};
