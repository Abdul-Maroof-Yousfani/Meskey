<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('backup_logs')) {
            return;
        }

        Schema::create('backup_logs', function (Blueprint $table) {
            $table->id();
            $table->string('type', 20); // scheduled | manual
            $table->string('status', 20)->index(); // queued | running | success | failed
            $table->dateTime('scheduled_for')->nullable()->index();
            $table->unsignedBigInteger('requested_by')->nullable();
            $table->string('file_name')->nullable();
            $table->unsignedBigInteger('file_size')->nullable();
            $table->string('dropbox_path')->nullable();
            $table->dateTime('started_at')->nullable();
            $table->dateTime('finished_at')->nullable();
            $table->dateTime('remote_deleted_at')->nullable();
            $table->text('error')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('backup_logs');
    }
};
