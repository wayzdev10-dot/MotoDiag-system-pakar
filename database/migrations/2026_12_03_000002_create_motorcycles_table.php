<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('motorcycles', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained('users')->restrictOnDelete();
            $table->string('brand', 80);
            $table->string('model', 100);
            $table->unsignedSmallInteger('year')->nullable();
            $table->string('plate_no', 20)->nullable();
            $table->unsignedInteger('last_odometer_km')->default(0);
            $table->string('photo_path', 255)->nullable();
            $table->boolean('is_active')->default(false);
            $table->timestamps();
            $table->softDeletes();

            $table->index(['user_id', 'is_active']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('motorcycles');
    }
};
