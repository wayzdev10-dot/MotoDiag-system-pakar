<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('oil_changes', function (Blueprint $table) {
            $table->id();
            $table->foreignId('motorcycle_id')->constrained('motorcycles')->restrictOnDelete();
            $table->foreignId('odometer_log_id')->nullable()->constrained('odometer_logs')->nullOnDelete();
            $table->string('brand', 100);
            $table->string('product_name', 150)->nullable();
            $table->string('viscosity', 30)->nullable();
            $table->unsignedInteger('volume_ml')->nullable();
            $table->decimal('price', 12, 2)->default(0);
            $table->date('change_date');
            $table->unsignedInteger('odometer_km');
            $table->unsignedInteger('next_target_km')->nullable();
            $table->date('next_target_date')->nullable();
            $table->string('oil_photo_path', 255)->nullable();
            $table->string('receipt_path', 255)->nullable();
            $table->text('notes')->nullable();
            $table->timestamps();

            $table->index(['motorcycle_id', 'change_date']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('oil_changes');
    }
};
