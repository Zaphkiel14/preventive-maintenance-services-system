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
        Schema::create('maintenance_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('device_id')->constrained('devices')->restrictOnDelete();
            $table->foreignId('checklist_template_id')->nullable()->constrained('checklist_templates')->nullOnDelete();
            $table->foreignId('performed_by')->constrained('users')->restrictOnDelete();
            $table->timestamp('performed_at')->nullable();
            $table->string('status');
            $table->string('condition_after')->nullable();
            $table->text('remarks')->nullable();
            $table->date('next_due_on')->nullable();
            $table->timestamp('started_at')->nullable();
            $table->string('conducted_by_name')->nullable();
            $table->string('conducted_by_position')->nullable();
            $table->string('verified_by_name')->nullable();
            $table->string('verified_by_position')->nullable();
            $table->string('number')->nullable()->unique();
            $table->string('kind')->default('scheduled');
            $table->date('scheduled_on')->nullable();
            $table->foreignId('follow_up_of_id')->nullable()->constrained('maintenance_logs')->nullOnDelete();
            $table->text('pending_reason')->nullable();
            $table->timestamp('pending_at')->nullable();
            $table->text('cancelled_reason')->nullable();
            $table->timestamp('cancelled_at')->nullable();
            $table->foreignId('cancelled_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->index(['device_id', 'performed_at']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('maintenance_logs');
    }
};
