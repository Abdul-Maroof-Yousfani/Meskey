<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // 1. Marking / labeling moves from the export order to each packing row (its file goes in the row's "attachment")
        if (!Schema::hasColumn('export_order_packing_items', 'marking_labeling')) {
            Schema::table('export_order_packing_items', function (Blueprint $table) {
                $table->text('marking_labeling')->nullable()->after('min_weight_empty_bags');
            });

            // Existing orders: every row gets the order's marking / labeling and file
            DB::table('export_order_packing_items as p')
                ->join('export_orders as o', 'o.id', '=', 'p.export_order_id')
                ->whereNotNull('o.marking_labeling')
                ->update(['p.marking_labeling' => DB::raw('o.marking_labeling')]);

            DB::table('export_order_packing_items as p')
                ->join('export_orders as o', 'o.id', '=', 'p.export_order_id')
                ->whereNotNull('o.attachment')
                ->whereNull('p.attachment')
                ->update(['p.attachment' => DB::raw('o.attachment')]);
        }

        // 2. Loading program truck: its DO packing row (marking) and a copy of that marking
        if (!Schema::hasColumn('loading_program_items', 'export_delivery_order_packing_item_id')) {
            Schema::table('loading_program_items', function (Blueprint $table) {
                $table->unsignedBigInteger('export_delivery_order_packing_item_id')->nullable()->after('delivery_order_id');
                $table->foreign('export_delivery_order_packing_item_id', 'fk_lpi_ex_do_packing_item')
                    ->references('id')->on('export_delivery_order_packing_items')->nullOnDelete();
                $table->text('marking_labeling')->nullable()->after('export_delivery_order_packing_item_id');
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasColumn('loading_program_items', 'export_delivery_order_packing_item_id')) {
            Schema::table('loading_program_items', function (Blueprint $table) {
                $table->dropForeign('fk_lpi_ex_do_packing_item');
                $table->dropColumn(['export_delivery_order_packing_item_id', 'marking_labeling']);
            });
        }

        if (Schema::hasColumn('export_order_packing_items', 'marking_labeling')) {
            Schema::table('export_order_packing_items', function (Blueprint $table) {
                $table->dropColumn('marking_labeling');
            });
        }
    }
};
