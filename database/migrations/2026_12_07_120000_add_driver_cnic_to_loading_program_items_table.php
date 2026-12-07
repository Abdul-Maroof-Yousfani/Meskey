<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Driver CNIC on loading program trucks (export Pending Loading Program / WhatsApp paste).
     */
    public function up(): void
    {
        if (Schema::hasTable('loading_program_items') && !Schema::hasColumn('loading_program_items', 'driver_cnic')) {
            Schema::table('loading_program_items', function (Blueprint $table) {
                $table->string('driver_cnic')->nullable()->after('contact_details');
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('loading_program_items') && Schema::hasColumn('loading_program_items', 'driver_cnic')) {
            Schema::table('loading_program_items', function (Blueprint $table) {
                $table->dropColumn('driver_cnic');
            });
        }
    }
};
