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
        Schema::table('devices', function (Blueprint $table) {
            $table->date('maintenance_cycle_started_on')->nullable();
        });

        // The cycle is anchored on the first completed service; existing due dates stay as they are.
        DB::table('maintenance_logs')
            ->where('status', 'completed')
            ->whereNotNull('performed_at')
            ->selectRaw('device_id, min(performed_at) as first_performed_at')
            ->groupBy('device_id')
            ->orderBy('device_id')
            ->get()
            ->each(function (object $row): void {
                DB::table('devices')->where('id', $row->device_id)->update([
                    'maintenance_cycle_started_on' => Carbon::parse($row->first_performed_at)->toDateString(),
                ]);
            });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('devices', function (Blueprint $table) {
            $table->dropColumn('maintenance_cycle_started_on');
        });
    }
};
