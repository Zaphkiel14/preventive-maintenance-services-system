<?php

namespace App\Console\Commands;

use App\Enums\MaintenanceWorkFilter;
use App\Enums\RegistrationStatus;
use App\Models\Devices;
use App\Models\MaintenanceVisits;
use App\Models\User;
use App\Notifications\DailySummary;
use Carbon\CarbonImmutable;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Notifications\DatabaseNotification;
use Throwable;

#[Signature('pmss:send-reminders')]
#[Description('Send each active person their summary for today and delete old notices')]
class SendReminders extends Command
{
    /** Notices are kept this many days. */
    private const KEEP_DAYS = 90;

    public function handle(): int
    {
        DatabaseNotification::query()->where('created_at', '<', now()->subDays(self::KEEP_DAYS))->delete();

        $today = CarbonImmutable::today();
        $overdue = Devices::query()->workList()->withWorkStatus(MaintenanceWorkFilter::Overdue)->count();
        $rejected = Devices::query()->where('registration_status', RegistrationStatus::Rejected)->count();
        $sent = 0;
        $failed = 0;

        User::query()->people()->active()->chunkById(100, function (Collection $users) use ($today, $overdue, $rejected, &$sent, &$failed): void {
            $visits = MaintenanceVisits::query()->open()
                ->whereIn('assigned_to', $users->modelKeys())
                ->whereDate('visit_on', '<=', $today->addDay())
                ->orderBy('visit_on')->orderBy('id')
                ->get()
                ->groupBy('assigned_to');

            foreach ($users as $user) {
                $summary = DailySummary::for($user->id, $today, $visits->get($user->id, collect()), $user->is_admin ? $overdue : 0, $user->is_admin ? $rejected : 0);

                if ($summary->isEmpty()) {
                    continue;
                }

                try {
                    $user->notify($summary);
                    $sent++;
                } catch (UniqueConstraintViolationException) {
                    // Already sent today, by an earlier run or another server.
                } catch (Throwable $exception) {
                    report($exception);
                    $failed++;
                }
            }
        });

        $this->info("Summaries sent: {$sent}; failed: {$failed}.");

        return $failed === 0 ? self::SUCCESS : self::FAILURE;
    }
}
