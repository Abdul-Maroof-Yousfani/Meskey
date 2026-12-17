<?php

use App\Models\Master\Account\Account;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Close out voucher of Forward Booking (App\Services\Finance\ForwardBookingLedgerService):
 *   - account Exchange Gain/Loss, found by its table_name marker (same marker as the Export ledger,
 *     so whichever migration runs first creates it)
 *   - voucher type FBC of its ledger rows
 *   - forward_bookings: which scenario was posted, when, by whom, and its Direct Payment Voucher
 * Safe to re-run: an existing account, voucher type or column is left alone.
 */
return new class extends Migration
{
    private const EXCHANGE_MARKER = 'export_exchange_gain_loss';
    private const VOUCHER_TYPE = 'FBC';

    private array $columns = [
        'close_out_voucher_scenario',
        'close_out_voucher_posted_at',
        'close_out_voucher_posted_by',
        'close_out_payment_voucher_id',
    ];

    public function up(): void
    {
        if (!Account::where('table_name', self::EXCHANGE_MARKER)->exists()) {
            $parent = Account::where('hierarchy_path', '5')->first();
            if (!$parent) {
                throw new \RuntimeException('Parent account 5 not found in the chart of accounts.');
            }

            // The AccountsObserver gives it the next hierarchy path under the parent and a unique_no
            Account::create(array_merge(
                getParamsForAccountCreationByPath($parent->company_id ?? 1, 'Exchange Gain/Loss', '5', self::EXCHANGE_MARKER),
                ['status' => 'active']
            ));
        }

        if (!DB::table('transaction_voucher_types')->where('code', self::VOUCHER_TYPE)->exists()) {
            DB::table('transaction_voucher_types')->insert([
                'name' => 'Forward Booking Close Out',
                'code' => self::VOUCHER_TYPE,
                'description' => 'Forward booking ledger',
                'status' => 'active',
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }

        Schema::table('forward_bookings', function (Blueprint $table) {
            if (!Schema::hasColumn('forward_bookings', 'close_out_voucher_scenario')) {
                $table->string('close_out_voucher_scenario', 20)->nullable()->after('closed_out_by');
            }
            if (!Schema::hasColumn('forward_bookings', 'close_out_voucher_posted_at')) {
                $table->timestamp('close_out_voucher_posted_at')->nullable()->after('close_out_voucher_scenario');
            }
            if (!Schema::hasColumn('forward_bookings', 'close_out_voucher_posted_by')) {
                $table->unsignedBigInteger('close_out_voucher_posted_by')->nullable()->after('close_out_voucher_posted_at');
            }
            if (!Schema::hasColumn('forward_bookings', 'close_out_payment_voucher_id')) {
                $table->unsignedBigInteger('close_out_payment_voucher_id')->nullable()->after('close_out_voucher_posted_by');
            }
        });
    }

    public function down(): void
    {
        $existing = array_values(array_filter($this->columns, fn ($column) => Schema::hasColumn('forward_bookings', $column)));
        if ($existing) {
            Schema::table('forward_bookings', fn (Blueprint $table) => $table->dropColumn($existing));
        }

        // Kept when it already has ledger rows; Exchange Gain/Loss is shared with the Export ledger and is kept
        $type = DB::table('transaction_voucher_types')->where('code', self::VOUCHER_TYPE)->first();
        if ($type && !DB::table('transactions')->where('transaction_voucher_type_id', $type->id)->exists()) {
            DB::table('transaction_voucher_types')->where('id', $type->id)->delete();
        }
    }
};
