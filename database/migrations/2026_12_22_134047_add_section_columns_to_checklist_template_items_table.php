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
        Schema::table('checklist_template_items', function (Blueprint $table) {
            $table->foreignId('section_id')->nullable()->constrained('checklist_template_sections')->cascadeOnDelete();
            $table->boolean('is_sub_item')->default(false);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('checklist_template_items', function (Blueprint $table) {
            $table->dropConstrainedForeignId('section_id');
            $table->dropColumn('is_sub_item');
        });
    }
};
