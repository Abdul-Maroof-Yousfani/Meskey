<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasColumn('payment_intimations', 'status')) {
            Schema::table('payment_intimations', function (Blueprint $table) {
                $table->enum('status', ['pending', 'verified', 'not_verified', 'rejected'])->default('pending')->after('payment_deposit');
            });
        }

        if (!Schema::hasColumn('payment_intimation_deposits', 'attachment')) {
            Schema::table('payment_intimation_deposits', function (Blueprint $table) {
                $table->string('attachment')->nullable()->after('payment_deposit');
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasColumn('payment_intimation_deposits', 'attachment')) {
            Schema::table('payment_intimation_deposits', function (Blueprint $table) {
                $table->dropColumn('attachment');
            });
        }

        if (Schema::hasColumn('payment_intimations', 'status')) {
            Schema::table('payment_intimations', function (Blueprint $table) {
                $table->dropColumn('status');
            });
        }
    }
};
