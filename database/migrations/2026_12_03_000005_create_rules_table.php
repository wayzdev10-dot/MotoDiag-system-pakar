<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('rules', function (Blueprint $table) {
            $table->id();
            $table->foreignId('damage_id')->constrained('damages')->restrictOnDelete();
            $table->string('code', 20)->unique();
            $table->string('name', 150);
            $table->enum('logic_operator', ['AND'])->default('AND');
            $table->smallInteger('priority')->default(100);
            $table->enum('approval_status', ['draft', 'review', 'approved', 'rejected'])->default('draft')->index();
            $table->boolean('is_active')->default(false)->index();
            $table->text('expert_reference')->nullable();
            $table->dateTime('approved_at')->nullable();
            $table->boolean('is_simulation')->default(false);
            $table->timestamps();

            $table->index(['approval_status', 'is_active', 'priority']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('rules');
    }
};
