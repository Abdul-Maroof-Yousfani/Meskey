<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Sales QC reject hone ke baad Loading Program ticket pe "Confirm Reject" ka record.
     */
    public function up(): void
    {
        Schema::table('loading_program_items', function (Blueprint $table) {
            $table->boolean('qc_reject_confirmed')->default(false)->after('process_status');
            $table->unsignedBigInteger('qc_reject_confirmed_by')->nullable()->after('qc_reject_confirmed');
            $table->timestamp('qc_reject_confirmed_at')->nullable()->after('qc_reject_confirmed_by');
            $table->text('qc_reject_remarks')->nullable()->after('qc_reject_confirmed_at');
            $table->json('qc_reject_attachments')->nullable()->after('qc_reject_remarks');
        });
    }

    public function down(): void
    {
        Schema::table('loading_program_items', function (Blueprint $table) {
            $table->dropColumn([
                'qc_reject_confirmed',
                'qc_reject_confirmed_by',
                'qc_reject_confirmed_at',
                'qc_reject_remarks',
                'qc_reject_attachments',
            ]);
        });
    }
};
