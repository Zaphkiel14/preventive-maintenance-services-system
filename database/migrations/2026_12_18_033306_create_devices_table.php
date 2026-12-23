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
        Schema::create('devices', function (Blueprint $table) {
            $table->id();
            $table->string('source');
            $table->unsignedBigInteger('ims_property_line_id')->nullable()->unique();
            $table->unsignedBigInteger('ims_inventory_item_id')->nullable()->index();
            $table->unsignedBigInteger('ims_document_id')->nullable();
            $table->string('ims_document_number')->nullable();
            $table->string('ims_document_type')->nullable();
            $table->string('ims_document_status')->nullable();
            $table->string('property_number')->nullable()->unique();
            $table->string('legacy_document_no')->nullable();
            $table->string('serial_number')->nullable();
            $table->string('serial_number_normalized')->nullable()->index();
            $table->string('brand')->nullable();
            $table->string('model')->nullable();
            $table->string('description')->nullable();
            $table->foreignId('equipment_type_id')->nullable()->constrained('equipment_types')->nullOnDelete();
            $table->string('custodian_name')->nullable();
            $table->string('custodian_position')->nullable();
            $table->string('location')->nullable();
            $table->string('location_detail')->nullable();
            $table->date('date_acquired')->nullable();
            $table->string('registration_status');
            $table->date('next_maintenance_due_on')->nullable()->index();
            $table->date('maintenance_cycle_started_on')->nullable();
            $table->timestamp('ims_updated_at')->nullable();
            $table->timestamp('last_synced_at')->nullable();
            $table->timestamps();
            $table->softDeletes();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('devices');
    }
};
