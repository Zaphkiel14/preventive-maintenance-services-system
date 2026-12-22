<?php

namespace App\Livewire\Concerns;

use App\Models\MaintenanceLogs;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Livewire\Attributes\Computed;

/**
 * The other closed maintenance (completed or cancelled) of the same device, shown beside a log.
 *
 * The page provides public int $logId and a log() computed property.
 */
trait ShowsDeviceHistory
{
    /**
     * The five most recent, newest first, with performer. Date each with closedAt().
     *
     * @return Collection<int, MaintenanceLogs>
     */
    #[Computed]
    public function history(): Collection
    {
        return $this->deviceHistory()->with('performer')->latestClosedFirst()->limit(5)->get();
    }

    /** How many there are in all. */
    #[Computed]
    public function historyCount(): int
    {
        return $this->deviceHistory()->count();
    }

    /** @return Builder<MaintenanceLogs> */
    private function deviceHistory(): Builder
    {
        return MaintenanceLogs::query()->closed()->where('device_id', $this->log()->device_id)->whereKeyNot($this->logId);
    }
}
