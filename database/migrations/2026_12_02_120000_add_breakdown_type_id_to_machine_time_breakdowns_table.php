<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('machine_time_breakdowns', function (Blueprint $table) {
            // Reason of a machine breakdown (plant_breakdown_types)
            $table->unsignedBigInteger('breakdown_type_id')->nullable()->after('production_voucher_machine_time_id');
            $table->foreign('breakdown_type_id', 'mtb_breakdown_type_fk')
                ->references('id')->on('plant_breakdown_types')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('machine_time_breakdowns', function (Blueprint $table) {
            $table->dropForeign('mtb_breakdown_type_fk');
            $table->dropColumn('breakdown_type_id');
        });
    }
};
