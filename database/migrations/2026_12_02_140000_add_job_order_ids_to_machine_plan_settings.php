<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('machine_plan_settings', function (Blueprint $table) {
            // All primary job orders of the plan (one plan per plant for several job orders);
            // job_order_id keeps the first of them for the screens that read a single job order
            $table->json('job_order_ids')->nullable()->after('job_order_id');
        });

        DB::table('machine_plan_settings')->whereNotNull('job_order_id')->orderBy('id')->each(function ($plan) {
            DB::table('machine_plan_settings')->where('id', $plan->id)
                ->update(['job_order_ids' => json_encode([(int) $plan->job_order_id])]);
        });
    }

    public function down(): void
    {
        Schema::table('machine_plan_settings', function (Blueprint $table) {
            $table->dropColumn('job_order_ids');
        });
    }
};
