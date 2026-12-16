<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Columns used by the Export ledger (App\Services\Export\ExportLedgerService):
 *
 * - stocks.voucher_type: export_in_transit (DC stock moved into Stock in Transit) and
 *   bill_of_lading (stock leaving Stock in Transit when the Bill of Lading is approved)
 * - transactions: currency_id / fc_amount / exchange_rate of rows posted from a foreign-currency amount
 * - delivery_order: the currency rate and the expected expenses accrued when an Export DO is approved
 * - delivery_challans.currency_rate: the currency rate taken when an Export DC is approved
 *   (its expenses and, on the Bill of Lading, its sale are booked at this rate)
 * - clearing_agents.rate_type: whether the agent's rate is per container or per MT
 */
return new class extends Migration
{
    private array $oldVoucherTypes = ['grn', 'gdn', 'sale_return', 'purchase_return', 'delivery_challan', 'qc', 'production_voucher', 'bag_issuance'];
    private array $newVoucherTypes = ['export_in_transit', 'bill_of_lading'];

    public function up(): void
    {
        $this->setStockVoucherTypes(array_merge($this->oldVoucherTypes, $this->newVoucherTypes));

        Schema::table('transactions', function (Blueprint $table) {
            if (!Schema::hasColumn('transactions', 'currency_id')) {
                $table->unsignedBigInteger('currency_id')->nullable()->after('amount');
            }
            if (!Schema::hasColumn('transactions', 'fc_amount')) {
                $table->decimal('fc_amount', 18, 4)->nullable()->after('currency_id');
            }
            if (!Schema::hasColumn('transactions', 'exchange_rate')) {
                $table->decimal('exchange_rate', 12, 4)->nullable()->after('fc_amount');
            }
        });

        Schema::table('delivery_order', function (Blueprint $table) {
            if (!Schema::hasColumn('delivery_order', 'accrual_currency_rate')) {
                $table->decimal('accrual_currency_rate', 12, 4)->nullable();
            }
            if (!Schema::hasColumn('delivery_order', 'export_accrual_snapshot')) {
                $table->longText('export_accrual_snapshot')->nullable();
            }
        });

        Schema::table('delivery_challans', function (Blueprint $table) {
            if (!Schema::hasColumn('delivery_challans', 'currency_rate')) {
                $table->decimal('currency_rate', 12, 4)->nullable();
            }
        });

        Schema::table('clearing_agents', function (Blueprint $table) {
            if (!Schema::hasColumn('clearing_agents', 'rate_type')) {
                $table->string('rate_type', 20)->default('per_container')->after('rate');
            }
        });
    }

    public function down(): void
    {
        if (!DB::table('stocks')->whereIn('voucher_type', $this->newVoucherTypes)->exists()) {
            $this->setStockVoucherTypes($this->oldVoucherTypes);
        }

        Schema::table('transactions', function (Blueprint $table) {
            foreach (['exchange_rate', 'fc_amount', 'currency_id'] as $column) {
                if (Schema::hasColumn('transactions', $column)) {
                    $table->dropColumn($column);
                }
            }
        });

        Schema::table('delivery_order', function (Blueprint $table) {
            foreach (['export_accrual_snapshot', 'accrual_currency_rate'] as $column) {
                if (Schema::hasColumn('delivery_order', $column)) {
                    $table->dropColumn($column);
                }
            }
        });

        Schema::table('delivery_challans', function (Blueprint $table) {
            if (Schema::hasColumn('delivery_challans', 'currency_rate')) {
                $table->dropColumn('currency_rate');
            }
        });

        Schema::table('clearing_agents', function (Blueprint $table) {
            if (Schema::hasColumn('clearing_agents', 'rate_type')) {
                $table->dropColumn('rate_type');
            }
        });
    }

    private function setStockVoucherTypes(array $types): void
    {
        $list = implode(',', array_map(fn ($t) => DB::getPdo()->quote($t), $types));
        DB::statement("ALTER TABLE `stocks` MODIFY `voucher_type` ENUM({$list}) NOT NULL");
    }
};
