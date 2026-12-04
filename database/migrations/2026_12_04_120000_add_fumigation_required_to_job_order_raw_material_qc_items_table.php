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
            // Compliance Decision: 'no' = fumigation will not be done (null = not decided / work order generated)
            if (!Schema::hasColumn('job_order_raw_material_qc_items', 'fumigation_decision')) {
                $table->string('fumigation_decision', 20)->nullable()->after('fumigation_required')->index();
            }
            if (!Schema::hasColumn('job_order_raw_material_qc_items', 'fumigation_decided_by')) {
                $table->unsignedBigInteger('fumigation_decided_by')->nullable()->after('fumigation_decision');
            }
            if (!Schema::hasColumn('job_order_raw_material_qc_items', 'fumigation_decided_at')) {
                $table->timestamp('fumigation_decided_at')->nullable()->after('fumigation_decided_by');
            }
        });
    }

    public function down(): void
    {
        Schema::table('job_order_raw_material_qc_items', function (Blueprint $table) {
            $table->dropIndex(['fumigation_decision']);
            $table->dropColumn(['fumigation_required', 'fumigation_decision', 'fumigation_decided_by', 'fumigation_decided_at']);
        });
    }
};
