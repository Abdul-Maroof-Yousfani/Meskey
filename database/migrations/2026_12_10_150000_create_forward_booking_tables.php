<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Export forward booking with the bank; closed out when the unrealized balance is settled at spot rate.
        if (!Schema::hasTable('forward_bookings')) {
            Schema::create('forward_bookings', function (Blueprint $table) {
                $table->engine = 'InnoDB';
                $table->id();
                $table->unsignedBigInteger('company_id')->nullable()->index();
                $table->string('booking_no')->index();
                $table->string('contract_no')->nullable();
                $table->unsignedBigInteger('bank_id')->nullable()->index();
                $table->date('booking_date');
                $table->string('currency', 20);
                $table->decimal('amount', 18, 2);
                $table->date('option_date');
                $table->date('expiry_date');
                $table->decimal('rate', 15, 4);
                $table->text('remarks')->nullable();
                $table->string('status', 20)->default('open'); // open | closed_out
                $table->date('close_out_date')->nullable();
                $table->decimal('close_out_spot_rate', 15, 4)->nullable();
                $table->decimal('close_out_amount', 18, 2)->nullable();
                $table->decimal('close_out_profit_loss', 18, 2)->nullable();
                $table->text('close_out_remarks')->nullable();
                $table->unsignedBigInteger('closed_out_by')->nullable();
                $table->unsignedBigInteger('created_by')->nullable();
                $table->unsignedBigInteger('updated_by')->nullable();
                $table->timestamps();
                $table->softDeletes();
            });
        }

        // One realization = E-Forms received, converted against one or more bookings, with optional adjustments.
        // One currency per realization (the E-Forms' currency); bookings and adjustments follow it.
        if (!Schema::hasTable('forward_booking_realizations')) {
            Schema::create('forward_booking_realizations', function (Blueprint $table) {
                $table->engine = 'InnoDB';
                $table->id();
                $table->unsignedBigInteger('company_id')->nullable()->index();
                $table->date('realization_date');
                $table->string('currency', 20)->nullable();
                $table->text('remarks')->nullable(); // overall remarks (E-Forms keep their own)
                // Set once a receipt voucher is made against this realization.
                $table->unsignedBigInteger('receipt_voucher_id')->nullable()->index();
                $table->unsignedBigInteger('created_by')->nullable();
                $table->unsignedBigInteger('updated_by')->nullable();
                $table->timestamps();
                $table->softDeletes();
            });
        }

        // E-Forms (export payment intimations) of a realization, kept as a snapshot with the remarks typed on it.
        // An intimation can be used across several realizations: amount = the part used in this one.
        if (!Schema::hasTable('forward_booking_realization_eforms')) {
            Schema::create('forward_booking_realization_eforms', function (Blueprint $table) {
                $table->engine = 'InnoDB';
                $table->id();
                $table->unsignedBigInteger('forward_booking_realization_id')->index('fb_real_eforms_realization_idx');
                $table->unsignedBigInteger('payment_intimation_id')->index('fb_real_eforms_pi_idx');
                $table->string('reference')->nullable();
                $table->string('sub_reference')->nullable();
                $table->string('form_e_no')->nullable();
                $table->decimal('amount', 18, 2)->default(0);
                $table->decimal('total_amount', 18, 2)->nullable();
                $table->string('currency', 20)->nullable();
                $table->unsignedBigInteger('bank_id')->nullable();
                $table->string('remarks')->nullable();
                $table->timestamps();
            });
        }

        // Exchange rate lines: part of one E-Form converted against a booking.
        // "Self" lines have no booking; charges (Nostro) when the booking bank differs from the E-Form bank.
        if (!Schema::hasTable('forward_booking_realization_lines')) {
            Schema::create('forward_booking_realization_lines', function (Blueprint $table) {
                $table->engine = 'InnoDB';
                $table->id();
                $table->unsignedBigInteger('forward_booking_realization_id')->index('fb_real_lines_realization_idx');
                $table->unsignedBigInteger('payment_intimation_id')->nullable()->index('fb_real_lines_pi_idx');
                $table->unsignedBigInteger('forward_booking_id')->nullable()->index('fb_real_lines_booking_idx');
                $table->decimal('amount', 18, 2);
                $table->decimal('rate', 15, 4);
                $table->string('rate_detail')->nullable();
                $table->decimal('charges', 18, 2)->nullable();
                $table->timestamps();
            });
        }

        // Optional adjustments: part of an E-Form kept/transferred to a bank account (e.g. retention account).
        if (!Schema::hasTable('forward_booking_realization_adjustments')) {
            Schema::create('forward_booking_realization_adjustments', function (Blueprint $table) {
                $table->engine = 'InnoDB';
                $table->id();
                $table->unsignedBigInteger('forward_booking_realization_id')->index('fb_real_adj_realization_idx');
                $table->unsignedBigInteger('payment_intimation_id')->index('fb_real_adj_pi_idx');
                $table->unsignedBigInteger('bank_id')->index('fb_real_adj_bank_idx');
                $table->string('currency', 20);
                $table->decimal('amount', 18, 2);
                $table->string('detail')->nullable();
                $table->timestamps();
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('forward_booking_realization_adjustments');
        Schema::dropIfExists('forward_booking_realization_lines');
        Schema::dropIfExists('forward_booking_realization_eforms');
        Schema::dropIfExists('forward_booking_realizations');
        Schema::dropIfExists('forward_bookings');
    }
};
