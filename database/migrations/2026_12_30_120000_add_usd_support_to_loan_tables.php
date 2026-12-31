<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

// USD loans: currency on the loan type, USD amount + rate on requests, settlements and repayments.
// Column checks: some databases already have these columns from the earlier separate migrations.
return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasColumn('loan_types', 'currency')) {
            Schema::table('loan_types', function (Blueprint $table) {
                // PKR or USD
                $table->string('currency', 3)->default('PKR')->after('description');
            });
        }

        // Only for USD loan types: loan_amount (PKR) = loan_amount_usd * conversion_rate
        foreach (['loan_requests', 'loan_settlements'] as $name) {
            if (! Schema::hasColumn($name, 'loan_amount_usd')) {
                Schema::table($name, function (Blueprint $table) {
                    $table->decimal('loan_amount_usd', 18, 2)->nullable()->after('loan_type_id');
                    $table->decimal('conversion_rate', 12, 4)->nullable()->after('loan_amount_usd');
                });
            }
        }

        if (! Schema::hasColumn('loan_repayments', 'amount_usd')) {
            Schema::table('loan_repayments', function (Blueprint $table) {
                // Only for USD loans: amount_usd = amount (PKR) / conversion_rate of the payment day
                $table->decimal('conversion_rate', 12, 4)->nullable()->after('amount');
                $table->decimal('amount_usd', 18, 5)->nullable()->after('conversion_rate');
            });
        }

        // Settlement amounts kept to 5 decimals, so the interest / principal split does not lose cents to rounding
        DB::statement('ALTER TABLE loan_repayments
            MODIFY amount DECIMAL(18, 5) NOT NULL,
            MODIFY amount_usd DECIMAL(18, 5) NULL,
            MODIFY interest_amount DECIMAL(18, 5) NOT NULL DEFAULT 0,
            MODIFY principal_amount DECIMAL(18, 5) NOT NULL DEFAULT 0');
    }

    public function down(): void
    {
        DB::statement('ALTER TABLE loan_repayments
            MODIFY amount DECIMAL(18, 2) NOT NULL,
            MODIFY interest_amount DECIMAL(18, 2) NOT NULL DEFAULT 0,
            MODIFY principal_amount DECIMAL(18, 2) NOT NULL DEFAULT 0');

        Schema::table('loan_repayments', function (Blueprint $table) {
            $table->dropColumn(['conversion_rate', 'amount_usd']);
        });

        foreach (['loan_settlements', 'loan_requests'] as $name) {
            Schema::table($name, function (Blueprint $table) {
                $table->dropColumn(['loan_amount_usd', 'conversion_rate']);
            });
        }

        Schema::table('loan_types', function (Blueprint $table) {
            $table->dropColumn('currency');
        });
    }
};
