<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('maintenance_visit_devices', function (Blueprint $table) {
            $table->id();
            $table->foreignId('maintenance_visit_id')->constrained('maintenance_visits')->cascadeOnDelete();
            $table->foreignId('device_id')->constrained('devices')->cascadeOnDelete();
            // Set once the device's scheduled maintenance is completed.
            $table->foreignId('maintenance_log_id')->nullable()->constrained('maintenance_logs')->nullOnDelete();
            $table->timestamps();

            $table->unique(['maintenance_visit_id', 'device_id']);
            $table->index(['device_id', 'maintenance_log_id']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('maintenance_visit_devices');
    }
};
