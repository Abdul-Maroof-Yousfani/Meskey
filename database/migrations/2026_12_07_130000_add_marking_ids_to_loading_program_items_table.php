<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Loading program truck par ek se zyada marking (DO packing rows):
     *  - export_delivery_order_packing_item_ids: selected markings, comma separated ids
     *    (export_delivery_order_packing_item_id pehli marking rakhta hai, purane code ke liye)
     *  - marking_qty_split: truck ki qty markings me kitni kitni gayi, JSON {"packing_item_id": qty}.
     *    Null ho to poori qty pehli marking par ginti hai.
     */
    public function up(): void
    {
        if (!Schema::hasTable('loading_program_items')) {
            return;
        }

        $hasSingleColumn = Schema::hasColumn('loading_program_items', 'export_delivery_order_packing_item_id');

        if (!Schema::hasColumn('loading_program_items', 'export_delivery_order_packing_item_ids')) {
            Schema::table('loading_program_items', function (Blueprint $table) use ($hasSingleColumn) {
                $column = $table->text('export_delivery_order_packing_item_ids')->nullable();
                if ($hasSingleColumn) {
                    $column->after('export_delivery_order_packing_item_id');
                }
            });

            // Purani single marking ko nayi list me copy
            if ($hasSingleColumn) {
                DB::table('loading_program_items')
                    ->whereNotNull('export_delivery_order_packing_item_id')
                    ->update(['export_delivery_order_packing_item_ids' => DB::raw('export_delivery_order_packing_item_id')]);
            }
        }

        if (!Schema::hasColumn('loading_program_items', 'marking_qty_split')) {
            Schema::table('loading_program_items', function (Blueprint $table) {
                $table->text('marking_qty_split')->nullable()->after('export_delivery_order_packing_item_ids');
            });
        }
    }

    public function down(): void
    {
        if (!Schema::hasTable('loading_program_items')) {
            return;
        }

        $columns = array_values(array_filter(
            ['export_delivery_order_packing_item_ids', 'marking_qty_split'],
            fn ($column) => Schema::hasColumn('loading_program_items', $column)
        ));

        if ($columns) {
            Schema::table('loading_program_items', function (Blueprint $table) use ($columns) {
                $table->dropColumn($columns);
            });
        }
    }
};
