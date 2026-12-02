<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('service_records', function (Blueprint $table) {
            $table->id();
            $table->foreignId('motorcycle_id')->constrained('motorcycles')->restrictOnDelete();
            $table->foreignId('diagnosis_id')->nullable()->constrained('diagnoses')->nullOnDelete();
            $table->foreignId('damage_id')->nullable()->constrained('damages')->nullOnDelete();
            $table->string('service_type', 100);
            $table->string('component_name', 150)->nullable();
            $table->text('description')->nullable();
            $table->date('service_date');
            $table->unsignedInteger('odometer_km')->nullable();
            $table->decimal('cost', 12, 2)->default(0);
            $table->enum('status', ['planned', 'in_progress', 'completed', 'cancelled'])->default('completed')->index();
            $table->enum('verification_status', ['unverified', 'mechanic_confirmed'])->default('unverified');
            $table->string('proof_photo_path', 255)->nullable();
            $table->timestamps();

            $table->index(['motorcycle_id', 'service_date']);
            $table->index(['motorcycle_id', 'damage_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('service_records');
    }
};
