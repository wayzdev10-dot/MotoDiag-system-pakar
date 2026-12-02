<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('odometer_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('motorcycle_id')->constrained('motorcycles')->restrictOnDelete();
            $table->unsignedInteger('reading_km');
            $table->dateTime('recorded_at');
            $table->string('photo_path', 255)->nullable();
            $table->enum('input_source', ['manual', 'photo_confirmed'])->default('manual');
            $table->boolean('is_correction')->default(false);
            $table->string('notes', 255)->nullable();
            $table->timestamps();

            $table->index(['motorcycle_id', 'recorded_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('odometer_logs');
    }
};
