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
        Schema::table('checklist_templates', function (Blueprint $table) {
            $table->foreignId('document_template_id')->nullable()->constrained('document_templates')->restrictOnDelete();
            $table->string('document_title')->nullable();
            $table->text('document_revision')->nullable();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('checklist_templates', function (Blueprint $table) {
            $table->dropConstrainedForeignId('document_template_id');
            $table->dropColumn(['document_title', 'document_revision']);
        });
    }
};
