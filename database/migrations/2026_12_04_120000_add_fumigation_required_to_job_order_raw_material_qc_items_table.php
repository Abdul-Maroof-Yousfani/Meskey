<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('job_order_raw_material_qc_items', function (Blueprint $table) {
            if (!Schema::hasColumn('job_order_raw_material_qc_items', 'fumigation_required')) {
                $table->boolean('fumigation_required')->default(false)->after('location_stock');
            }
        });
    }

    public function down(): void
    {
        Schema::table('job_order_raw_material_qc_items', function (Blueprint $table) {
            $table->dropColumn('fumigation_required');
        });
    }
};
