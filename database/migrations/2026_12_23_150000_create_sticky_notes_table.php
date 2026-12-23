<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('sticky_notes')) {
            return;
        }

        Schema::create('sticky_notes', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('user_id')->index();
            $table->text('body')->nullable();
            $table->string('color', 16)->default('yellow');
            // stuck on the screen or kept in the notes panel only
            $table->boolean('pinned')->default(false);
            // spot on the screen, as a fraction of the window (0..1)
            $table->decimal('pos_x', 6, 4)->nullable();
            $table->decimal('pos_y', 6, 4)->nullable();
            $table->unsignedSmallInteger('width')->nullable();
            $table->unsignedSmallInteger('height')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('sticky_notes');
    }
};
