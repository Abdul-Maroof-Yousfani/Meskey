<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Text a user edited on a printed letter (print-letter layout), saved per letter type and record.
     */
    public function up(): void
    {
        Schema::create('print_letter_texts', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('company_id')->nullable()->index();
            $table->string('letter_type', 60);
            $table->unsignedBigInteger('record_id');
            $table->json('content');
            $table->unsignedBigInteger('updated_by')->nullable();
            $table->timestamps();

            $table->unique(['letter_type', 'record_id'], 'print_letter_texts_type_record_unique');
        });

        if (Schema::hasColumn('payment_intimation_deposits', 'currency_id')) {
            return;
        }

        Schema::table('payment_intimation_deposits', function (Blueprint $table) {
            $table->unsignedBigInteger('currency_id')->nullable()->after('export_form_e_id');
            $table->index('currency_id', 'pi_deposits_currency_idx');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('print_letter_texts');

        if (!Schema::hasColumn('payment_intimation_deposits', 'currency_id')) {
            return;
        }

        Schema::table('payment_intimation_deposits', function (Blueprint $table) {
            $table->dropIndex('pi_deposits_currency_idx');
            $table->dropColumn('currency_id');
        });
    }
};
