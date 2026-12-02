<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('machine_plan_settings', function (Blueprint $table) {
            // All secondary job orders of the plan; secondary_job_order_id keeps the first of them
            $table->json('secondary_job_order_ids')->nullable()->after('secondary_job_order_id');
        });

        DB::table('machine_plan_settings')->whereNotNull('secondary_job_order_id')->orderBy('id')->each(function ($plan) {
            DB::table('machine_plan_settings')->where('id', $plan->id)
                ->update(['secondary_job_order_ids' => json_encode([(int) $plan->secondary_job_order_id])]);
        });
    }

    public function down(): void
    {
        Schema::table('machine_plan_settings', function (Blueprint $table) {
            $table->dropColumn('secondary_job_order_ids');
        });
    }
};
