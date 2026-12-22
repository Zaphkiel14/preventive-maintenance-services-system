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
        Schema::table('maintenance_logs', function (Blueprint $table) {
            $table->timestamp('started_at')->nullable();
            $table->string('conducted_by_name')->nullable();
            $table->string('conducted_by_position')->nullable();
            $table->string('verified_by_name')->nullable();
            $table->string('verified_by_position')->nullable();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('maintenance_logs', function (Blueprint $table) {
            $table->dropColumn(['started_at', 'conducted_by_name', 'conducted_by_position', 'verified_by_name', 'verified_by_position']);
        });
    }
};
