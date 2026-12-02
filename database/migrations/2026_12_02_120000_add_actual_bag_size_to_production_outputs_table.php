<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('production_outputs', function (Blueprint $table) {
            // Packed in (KG) as per the job order (bag_size is what was actually entered and can be changed)
            $table->decimal('actual_bag_size', 10, 2)->nullable()->after('bag_size');
        });

        // Existing outputs linked to a job order packing item: take its packing size
        DB::statement('
            UPDATE production_outputs po
            JOIN job_order_packing_items jopi ON jopi.id = po.job_order_packing_item_id
            SET po.actual_bag_size = jopi.bag_size
            WHERE po.actual_bag_size IS NULL AND jopi.bag_size IS NOT NULL
        ');
    }

    public function down(): void
    {
        Schema::table('production_outputs', function (Blueprint $table) {
            $table->dropColumn('actual_bag_size');
        });
    }
};
