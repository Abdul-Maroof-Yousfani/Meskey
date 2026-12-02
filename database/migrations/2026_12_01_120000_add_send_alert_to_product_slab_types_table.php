<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('product_slab_types', function (Blueprint $table) {
            // Output Analysis QC alert is raised for this slab type only when checked (e.g. Moisture)
            $table->boolean('send_alert')->default(false)->after('for_general_item');
        });
    }

    public function down(): void
    {
        Schema::table('product_slab_types', function (Blueprint $table) {
            $table->dropColumn('send_alert');
        });
    }
};
