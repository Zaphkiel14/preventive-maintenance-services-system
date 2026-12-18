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
        Schema::create('ims_item_type_mappings', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('ims_inventory_item_id')->unique();
            $table->string('ims_item_code')->nullable();
            $table->string('ims_item_name')->nullable();
            $table->foreignId('equipment_type_id')->constrained('equipment_types')->restrictOnDelete();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('ims_item_type_mappings');
    }
};
