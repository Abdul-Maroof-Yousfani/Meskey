<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // These columns were added to an already-run migration, so DBs that ran the old version are missing them
        Schema::table('job_order_raw_material_qc_items', function (Blueprint $table) {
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
        // Intentionally empty: on fresh DBs these columns belong to the 2026_12_04_120000 migration
    }
};
