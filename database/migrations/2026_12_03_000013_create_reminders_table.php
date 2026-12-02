<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('reminders', function (Blueprint $table) {
            $table->id();
            $table->foreignId('motorcycle_id')->constrained('motorcycles')->restrictOnDelete();
            $table->foreignId('oil_change_id')->nullable()->constrained('oil_changes')->nullOnDelete();
            $table->foreignId('service_record_id')->nullable()->constrained('service_records')->nullOnDelete();
            $table->string('title', 150);
            $table->enum('reminder_type', ['date', 'kilometer', 'both'])->default('date');
            $table->unsignedInteger('target_km')->nullable();
            $table->date('target_date')->nullable();
            $table->unsignedInteger('lead_km')->nullable();
            $table->unsignedInteger('lead_days')->nullable();
            $table->enum('status', ['active', 'upcoming', 'due', 'overdue', 'completed', 'dismissed'])->default('active');
            $table->dateTime('last_notified_at')->nullable();
            $table->timestamps();

            $table->index(['motorcycle_id', 'status', 'target_date']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('reminders');
    }
};
