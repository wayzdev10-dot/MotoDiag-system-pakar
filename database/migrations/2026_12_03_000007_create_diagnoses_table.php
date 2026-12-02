<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('diagnoses', function (Blueprint $table) {
            $table->id();
            $table->foreignId('motorcycle_id')->constrained('motorcycles')->restrictOnDelete();
            $table->foreignId('user_id')->constrained('users')->restrictOnDelete();
            $table->text('complaint');
            $table->dateTime('diagnosis_date');
            $table->unsignedInteger('km_at_diagnosis')->nullable();
            $table->enum('status', ['draft', 'submitted', 'completed', 'no_match', 'referred', 'failed'])->default('draft')->index();
            $table->timestamps();

            $table->index(['motorcycle_id', 'diagnosis_date']);
            $table->index(['user_id', 'diagnosis_date']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('diagnoses');
    }
};
