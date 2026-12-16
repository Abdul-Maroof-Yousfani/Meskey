<?php

use App\Models\Master\Account\Account;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Chart-of-accounts heads used by the Export ledger (App\Services\Export\ExportLedgerService).
 *
 * Each account carries a fixed table_name marker; the service finds the account by that marker,
 * so its hierarchy path or name can be changed later without breaking the postings.
 *
 *   2-10 Accrued Operational Liability  -> export expense accruals (Labour uses the existing 2-10-2)
 *   5    Expense                        -> new export expense heads (Transporter / Labour /
 *                                          Commission / Weighbridge reuse 5-3 / 5-4 / 5-5 / 5-7)
 *   2    Liabilities                    -> Shipping Line Payable (one account for every shipping line)
 *
 * Also adds the "Export Delivery Order" and "Bill of Lading" transaction voucher types.
 * Safe to re-run: an account or voucher type that already exists is left alone.
 */
return new class extends Migration
{
    /** parent hierarchy path => [table_name marker => account name], created in this order */
    private array $accounts = [
        '2-10' => [
            'export_accrual_transporter' => 'Accrued Transporter',
            'export_accrual_commission' => 'Accrued Commission',
            'export_accrual_sea_freight' => 'Accrued Sea Freight',
            'export_accrual_clearing_agent' => 'Accrued Clearing Agent',
            'export_accrual_fumigation' => 'Accrued Fumigation',
            'export_accrual_inspection' => 'Accrued Inspection',
            'export_accrual_weighbridge' => 'Accrued Weighbridge',
        ],
        '5' => [
            'export_expense_sea_freight' => 'Sea Freight Expense',
            'export_expense_clearing_agent' => 'Clearing Agent Expense',
            'export_expense_fumigation' => 'Fumigation Expense',
            'export_expense_inspection' => 'Inspection Expense',
            'export_exchange_gain_loss' => 'Exchange Gain/Loss',
        ],
        '2' => [
            'shipping_line_payable' => 'Shipping Line Payable',
        ],
    ];

    private array $voucherTypes = [
        'EDO' => 'Export Delivery Order',
        'BL' => 'Bill of Lading',
    ];

    public function up(): void
    {
        foreach ($this->accounts as $parentPath => $children) {
            $parent = Account::where('hierarchy_path', $parentPath)->first();
            if (!$parent) {
                throw new \RuntimeException("Parent account {$parentPath} not found in the chart of accounts.");
            }

            foreach ($children as $marker => $name) {
                if (Account::where('table_name', $marker)->exists()) {
                    continue;
                }

                // The AccountsObserver gives it the next hierarchy path under the parent and a unique_no
                Account::create(array_merge(
                    getParamsForAccountCreationByPath($parent->company_id ?? 1, $name, $parentPath, $marker),
                    ['status' => 'active']
                ));
            }
        }

        foreach ($this->voucherTypes as $code => $name) {
            if (!DB::table('transaction_voucher_types')->where('code', $code)->exists()) {
                DB::table('transaction_voucher_types')->insert([
                    'name' => $name,
                    'code' => $code,
                    'description' => 'Export ledger',
                    'status' => 'active',
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
            }
        }
    }

    public function down(): void
    {
        $markers = collect($this->accounts)->flatMap(fn ($children) => array_keys($children))->all();

        // An account that already has ledger rows is kept, so no posting is left without its account
        $usedIds = DB::table('transactions')
            ->whereIn('account_id', Account::whereIn('table_name', $markers)->pluck('id'))
            ->pluck('account_id')
            ->unique()
            ->all();

        Account::whereIn('table_name', $markers)->whereNotIn('id', $usedIds)->forceDelete();

        foreach (array_keys($this->voucherTypes) as $code) {
            $type = DB::table('transaction_voucher_types')->where('code', $code)->first();
            if ($type && !DB::table('transactions')->where('transaction_voucher_type_id', $type->id)->exists()) {
                DB::table('transaction_voucher_types')->where('id', $type->id)->delete();
            }
        }
    }
};
