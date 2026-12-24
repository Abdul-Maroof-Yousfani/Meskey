<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Skipped where the table already exists (local DB ran the old split migrations)
        if (!Schema::hasTable('insurance_types')) {
            // Insurance > Setup > Insurance Types (Fire, Stock, Motor, Marine ...)
            Schema::create('insurance_types', function (Blueprint $table) {
                $table->id();
                $table->foreignId('company_id')->constrained('companies')->cascadeOnDelete();
                $table->string('name', 150); // short enough for the unique index on MyISAM (1000 byte limit)
                $table->text('description')->nullable();
                $table->enum('status', ['active', 'inactive'])->default('active');
                $table->timestamps();

                $table->unique(['company_id', 'name']);
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('insurance_types');
    }
};
