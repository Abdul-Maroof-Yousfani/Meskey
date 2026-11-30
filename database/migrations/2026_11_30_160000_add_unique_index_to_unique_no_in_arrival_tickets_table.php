<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('arrival_tickets', function (Blueprint $table) {
            $table->unique(['company_id', 'unique_no'], 'arrival_tickets_company_unique_no_unique');
        });
    }

    public function down(): void
    {
        Schema::table('arrival_tickets', function (Blueprint $table) {
            // MySQL drops the plain company_id index once this one covers the foreign key,
            // so make sure one exists before removing it.
            if (!Schema::hasIndex('arrival_tickets', 'arrival_tickets_company_id_foreign')) {
                $table->index('company_id', 'arrival_tickets_company_id_foreign');
            }
        });

        Schema::table('arrival_tickets', function (Blueprint $table) {
            $table->dropUnique('arrival_tickets_company_unique_no_unique');
        });
    }
};
