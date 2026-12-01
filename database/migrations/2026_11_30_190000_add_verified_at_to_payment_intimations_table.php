<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasColumn('payment_intimations', 'verified_at')) {
            Schema::table('payment_intimations', function (Blueprint $table) {
                $table->dateTime('verified_at')->nullable()->after('status');
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasColumn('payment_intimations', 'verified_at')) {
            Schema::table('payment_intimations', function (Blueprint $table) {
                $table->dropColumn('verified_at');
            });
        }
    }
};
