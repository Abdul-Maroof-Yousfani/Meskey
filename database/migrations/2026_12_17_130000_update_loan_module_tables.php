<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * All loan module changes in one migration:
 *  1. bank_loan_limit_securities: securities pledged against a bank loan limit
 *  2. loan_settlements: many disbursements per loan request, receipt voucher, is_close
 *  3. master_banks: loan and markup ledger accounts
 *  4. banks: master_bank_id
 *  5. loan_repayments: interest / principal split, bank account
 *  6. loan_types: new master, replaces the fixed loan_type keys
 *  7. loan_documents: SBP documentation files
 *
 * Every step is skipped when it is already done, so it can be run again after a failure
 * and on databases that already ran the old separate migrations.
 */
return new class extends Migration
{
    // Default types every company starts with: old fixed key => [name, short name]
    private array $loanTypes = [
        'efs_part_1' => ['EFS Part I (Transaction Based)', 'EFS Part I'],
        'efs_part_2' => ['EFS Part II (Performance Based)', 'EFS Part II'],
        'ltff' => ['LTFF (Long Term Financing Facility)', 'LTFF'],
        'fe_25' => ['FE-25 Export Finance', 'FE-25'],
        'fapc' => ['FAPC (Finance Against Packing Credit)', 'FAPC'],
        'fafb' => ['FAFB (Finance Against Foreign Bills)', 'FAFB'],
        'running_finance' => ['Running Finance', 'RF'],
        'cash_finance' => ['Cash Finance', 'CF'],
        'term_finance' => ['Term Finance', 'TF'],
        'other' => ['Other', 'Other'],
    ];

    public function up(): void
    {
        // 1. Securities pledged against a bank loan limit
        if (!Schema::hasTable('bank_loan_limit_securities')) {
            Schema::create('bank_loan_limit_securities', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('bank_loan_limit_id');
                $table->string('description');
                $table->decimal('value', 18, 2);
                $table->string('attachment')->nullable();
                $table->string('attachment_name')->nullable();
                $table->timestamps();
            });
        }
        $this->addForeign('bank_loan_limit_securities', 'bank_loan_limit_id', 'bank_loan_limits', 'cascade');

        // 2. One loan request can have many disbursements: drop the unique index, keep the FK
        if ($this->hasIndex('loan_settlements', 'loan_settlements_loan_request_id_unique')) {
            if ($this->hasForeign('loan_settlements', 'loan_settlements_loan_request_id_foreign')) {
                Schema::table('loan_settlements', fn (Blueprint $table) => $table->dropForeign(['loan_request_id']));
            }
            Schema::table('loan_settlements', fn (Blueprint $table) => $table->dropUnique(['loan_request_id']));
        }
        $this->addForeign('loan_settlements', 'loan_request_id', 'loan_requests', 'restrict');

        // RV created for a loan disbursement
        $this->addColumn('loan_settlements', 'receipt_voucher_id', fn (Blueprint $table) => $table
            ->unsignedBigInteger('receipt_voucher_id')->nullable()->after('interest_amount'));
        $this->addForeign('loan_settlements', 'receipt_voucher_id', 'receipt_vouchers', 'set null');

        // Loan > SBP Documentation "Close Loan": 1 = closed, no more documents
        $this->addColumn('loan_settlements', 'is_close', fn (Blueprint $table) => $table
            ->boolean('is_close')->default(false)->after('receipt_voucher_id'));

        // 3. Loan liability account of each bank (auto created under Liabilities > Bank Loans)
        $this->addColumn('master_banks', 'loan_account_id', fn (Blueprint $table) => $table
            ->unsignedBigInteger('loan_account_id')->nullable()->after('short_name'));
        $this->addForeign('master_banks', 'loan_account_id', 'accounts', 'set null');

        // Markup expense account of the bank (Expense > Markup on Bank Loans > "<Bank> - Markup")
        $this->addColumn('master_banks', 'markup_account_id', fn (Blueprint $table) => $table
            ->unsignedBigInteger('markup_account_id')->nullable()->after('loan_account_id'));
        $this->addForeign('master_banks', 'markup_account_id', 'accounts', 'set null');

        // 4. Bank account (Master > Bank Accounts) belongs to a registered bank (Master > Manage Banks)
        $this->addColumn('banks', 'master_bank_id', fn (Blueprint $table) => $table
            ->unsignedBigInteger('master_bank_id')->nullable()->after('company_id'));
        $this->addForeign('banks', 'master_bank_id', 'master_banks', 'set null');

        // 5. Bank account the settlement is paid from
        $this->addColumn('loan_repayments', 'bank_account_id', fn (Blueprint $table) => $table
            ->unsignedBigInteger('bank_account_id')->nullable()->after('loan_settlement_id'));
        $this->addForeign('loan_repayments', 'bank_account_id', 'banks', 'set null');

        // Settlement split: interest part and principal part (see LoanSettlement::buildSchedule)
        $this->addColumn('loan_repayments', 'includes_interest', fn (Blueprint $table) => $table
            ->boolean('includes_interest')->default(false)->after('amount'));
        $this->addColumn('loan_repayments', 'interest_amount', fn (Blueprint $table) => $table
            ->decimal('interest_amount', 18, 2)->default(0)->after('includes_interest'));
        $this->addColumn('loan_repayments', 'principal_amount', fn (Blueprint $table) => $table
            ->decimal('principal_amount', 18, 2)->default(0)->after('interest_amount'));

        // Settlements made before the split: whole amount was principal
        DB::table('loan_repayments')
            ->where('interest_amount', 0)
            ->where('principal_amount', 0)
            ->update(['principal_amount' => DB::raw('amount')]);

        // 6. Loan types master
        if (!Schema::hasTable('loan_types')) {
            Schema::create('loan_types', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('company_id')->index();
                $table->string('name', 150);
                $table->string('short_name', 50)->nullable();
                $table->text('description')->nullable();
                // Where a loan of this type is closed:
                //   settlement        -> closed as soon as the settlement is complete (nothing left to pay)
                //   sbp_documentation -> after settlement it still needs SBP documentation, then closed
                $table->string('closes_on', 30)->default('settlement');
                $table->enum('status', ['active', 'inactive'])->default('active');
                $table->timestamps();

                $table->unique(['company_id', 'name']);
            });
        }
        $this->addColumn('loan_types', 'closes_on', fn (Blueprint $table) => $table
            ->string('closes_on', 30)->default('settlement')->after('description'));
        $this->addDefaultLoanTypes();

        foreach (['loan_requests', 'loan_settlements'] as $name) {
            $this->addColumn($name, 'loan_type_id', fn (Blueprint $table) => $table
                ->unsignedBigInteger('loan_type_id')->nullable()->after('master_bank_id'));
            $this->addForeign($name, 'loan_type_id', 'loan_types', 'restrict');
            $this->moveLoanTypeToId($name);
        }

        // 7. SBP documentation: files uploaded against a fully settled loan disbursement (loan_settlements)
        if (!Schema::hasTable('loan_documents')) {
            Schema::create('loan_documents', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('company_id');
                $table->unsignedBigInteger('loan_settlement_id');
                $table->string('title')->nullable();
                $table->string('file_path');
                $table->string('file_name');
                $table->string('file_type')->nullable();
                $table->unsignedBigInteger('file_size')->nullable();
                $table->unsignedBigInteger('uploaded_by')->nullable();
                $table->timestamps();
            });
        }
        $this->addForeign('loan_documents', 'company_id', 'companies', 'cascade');
        $this->addForeign('loan_documents', 'loan_settlement_id', 'loan_settlements', 'cascade');
        $this->addForeign('loan_documents', 'uploaded_by', 'users', 'set null');
    }

    /** loan_request_id stays non-unique: requests may already have several disbursements. */
    public function down(): void
    {
        Schema::dropIfExists('loan_documents');

        foreach (['loan_requests', 'loan_settlements'] as $name) {
            $this->addColumn($name, 'loan_type', fn (Blueprint $table) => $table
                ->string('loan_type', 50)->nullable()->after('master_bank_id'));

            if (Schema::hasColumn($name, 'loan_type_id')) {
                DB::table($name)->whereNotNull('loan_type_id')->update(['loan_type' => 'other']);
                foreach ($this->loanTypes as $key => [$typeName]) {
                    DB::table($name)
                        ->whereIn('loan_type_id', DB::table('loan_types')->where('name', $typeName)->pluck('id'))
                        ->update(['loan_type' => $key]);
                }
            }
            $this->dropColumnWithForeign($name, 'loan_type_id');
        }
        Schema::dropIfExists('loan_types');

        $this->dropColumnWithForeign('loan_repayments', 'bank_account_id');
        $this->dropColumnWithForeign('loan_repayments', 'includes_interest');
        $this->dropColumnWithForeign('loan_repayments', 'interest_amount');
        $this->dropColumnWithForeign('loan_repayments', 'principal_amount');
        $this->dropColumnWithForeign('banks', 'master_bank_id');
        $this->dropColumnWithForeign('master_banks', 'markup_account_id');
        $this->dropColumnWithForeign('master_banks', 'loan_account_id');
        $this->dropColumnWithForeign('loan_settlements', 'is_close');
        $this->dropColumnWithForeign('loan_settlements', 'receipt_voucher_id');

        Schema::dropIfExists('bank_loan_limit_securities');
    }

    private function addDefaultLoanTypes(): void
    {
        $now = now();

        foreach (DB::table('companies')->pluck('id') as $companyId) {
            if (DB::table('loan_types')->where('company_id', $companyId)->exists()) {
                continue;
            }

            DB::table('loan_types')->insert(array_map(fn ($type) => [
                'company_id' => $companyId,
                'name' => $type[0],
                'short_name' => $type[1],
                'status' => 'active',
                'created_at' => $now,
                'updated_at' => $now,
            ], array_values($this->loanTypes)));
        }
    }

    /** Old loan_type key -> id of the same type in the row's company, then the old column goes. */
    private function moveLoanTypeToId(string $name): void
    {
        if (!Schema::hasColumn($name, 'loan_type')) {
            return;
        }

        foreach (DB::table($name)->whereNotNull('loan_type')->whereNull('loan_type_id')->get(['id', 'company_id', 'loan_type']) as $row) {
            $typeId = DB::table('loan_types')
                ->where('company_id', $row->company_id)
                ->where('name', $this->loanTypes[$row->loan_type][0] ?? null)
                ->value('id');

            DB::table($name)->where('id', $row->id)->update(['loan_type_id' => $typeId]);
        }

        Schema::table($name, fn (Blueprint $table) => $table->dropColumn('loan_type'));
    }

    private function addColumn(string $name, string $column, Closure $definition): void
    {
        if (!Schema::hasColumn($name, $column)) {
            Schema::table($name, function (Blueprint $table) use ($definition) {
                $definition($table);
            });
        }
    }

    /** MySQL rejects an FK from an InnoDB table to a MyISAM one, so those get a plain index. */
    private function addForeign(string $name, string $column, string $parent, string $onDelete): void
    {
        $key = "{$name}_{$column}_foreign";
        if ($this->hasForeign($name, $key)) {
            return;
        }

        if ($this->isInnoDb($name) && $this->isInnoDb($parent)) {
            Schema::table($name, fn (Blueprint $table) => $table
                ->foreign($column, $key)->references('id')->on($parent)->onDelete($onDelete));
        } elseif (!$this->hasIndex($name, $key)) {
            Schema::table($name, fn (Blueprint $table) => $table->index($column, $key));
        }
    }

    private function dropColumnWithForeign(string $name, string $column): void
    {
        if (!Schema::hasColumn($name, $column)) {
            return;
        }

        if ($this->hasForeign($name, "{$name}_{$column}_foreign")) {
            Schema::table($name, fn (Blueprint $table) => $table->dropForeign([$column]));
        }
        Schema::table($name, fn (Blueprint $table) => $table->dropColumn($column));
    }

    private function hasForeign(string $name, string $key): bool
    {
        return DB::table('information_schema.TABLE_CONSTRAINTS')
            ->where('TABLE_SCHEMA', DB::getDatabaseName())
            ->where('TABLE_NAME', $name)
            ->where('CONSTRAINT_NAME', $key)
            ->where('CONSTRAINT_TYPE', 'FOREIGN KEY')
            ->exists();
    }

    private function hasIndex(string $name, string $key): bool
    {
        return DB::table('information_schema.STATISTICS')
            ->where('TABLE_SCHEMA', DB::getDatabaseName())
            ->where('TABLE_NAME', $name)
            ->where('INDEX_NAME', $key)
            ->exists();
    }

    private function isInnoDb(string $name): bool
    {
        return DB::table('information_schema.TABLES')
            ->where('TABLE_SCHEMA', DB::getDatabaseName())
            ->where('TABLE_NAME', $name)
            ->where('ENGINE', 'InnoDB')
            ->exists();
    }
};
