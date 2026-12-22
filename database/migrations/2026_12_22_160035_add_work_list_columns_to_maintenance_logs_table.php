<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('maintenance_logs', function (Blueprint $table) {
            $table->string('number')->nullable()->unique();
            $table->string('kind')->default('scheduled');
            $table->date('scheduled_on')->nullable();
            $table->foreignId('follow_up_of_id')->nullable()->constrained('maintenance_logs')->nullOnDelete();
            $table->text('pending_reason')->nullable();
            $table->timestamp('pending_at')->nullable();
        });

        DB::table('maintenance_logs')->select(['id', 'created_at'])->orderBy('id')->chunkById(500, function ($logs): void {
            foreach ($logs as $log) {
                $year = Carbon::parse($log->created_at ?? now())->year;

                DB::table('maintenance_logs')->where('id', $log->id)->update(['number' => sprintf('PM-%d-%05d', $year, $log->id)]);
            }
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('maintenance_logs', function (Blueprint $table) {
            $table->dropConstrainedForeignId('follow_up_of_id');
            $table->dropUnique(['number']);
            $table->dropColumn(['number', 'kind', 'scheduled_on', 'pending_reason', 'pending_at']);
        });
    }
};
