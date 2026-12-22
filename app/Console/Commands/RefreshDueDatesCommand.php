<?php

namespace App\Console\Commands;

use App\Services\MaintenanceSchedule;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

#[Signature('pmss:refresh-due-dates')]
#[Description('Set the due date of equipment that has never been serviced')]
class RefreshDueDatesCommand extends Command
{
    public function handle(MaintenanceSchedule $schedule): int
    {
        $changed = $schedule->refreshUnserviced();

        $this->info("Updated the due date of {$changed} device(s).");

        return self::SUCCESS;
    }
}
