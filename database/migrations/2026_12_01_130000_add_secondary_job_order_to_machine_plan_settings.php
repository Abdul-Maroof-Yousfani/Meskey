<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('machine_plan_settings', function (Blueprint $table) {
            // job_order_id is the primary job order; this one is optional
            $table->unsignedBigInteger('secondary_job_order_id')->nullable()->after('job_order_id');
            $table->foreign('secondary_job_order_id')->references('id')->on('job_orders')->onDelete('set null');
        });
    }

    public function down(): void
    {
        Schema::table('machine_plan_settings', function (Blueprint $table) {
            $table->dropForeign(['secondary_job_order_id']);
            $table->dropColumn('secondary_job_order_id');
        });
    }
};
