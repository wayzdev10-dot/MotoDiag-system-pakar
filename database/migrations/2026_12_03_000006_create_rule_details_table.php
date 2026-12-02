<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('rule_details', function (Blueprint $table) {
            $table->id();
            $table->foreignId('rule_id')->constrained('rules')->cascadeOnDelete();
            $table->foreignId('symptom_id')->constrained('symptoms')->restrictOnDelete();
            $table->enum('expected_answer', ['yes', 'no']);
            $table->timestamps();

            $table->unique(['rule_id', 'symptom_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('rule_details');
    }
};
