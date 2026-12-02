<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('diagnosis_results', function (Blueprint $table) {
            $table->id();
            $table->foreignId('diagnosis_id')->constrained('diagnoses')->cascadeOnDelete();
            $table->foreignId('damage_id')->constrained('damages')->restrictOnDelete();
            $table->foreignId('rule_id')->constrained('rules')->restrictOnDelete();
            $table->smallInteger('result_rank')->nullable();
            $table->json('evidence_summary');
            $table->enum('result_status', ['possible', 'refer_to_mechanic'])->default('possible');
            $table->timestamps();

            $table->index(['diagnosis_id', 'damage_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('diagnosis_results');
    }
};
