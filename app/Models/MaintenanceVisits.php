<?php

namespace App\Models;

use App\Enums\MaintenanceVisitStatus;
use Database\Factories\MaintenanceVisitsFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

/**
 * A planned visit: one technician, one office, one day and the devices to service there. Planning never changes a due
 * date.
 *
 * @property int $id
 * @property Carbon $visit_on
 * @property string|null $location Null for equipment with no office recorded.
 * @property int $assigned_to
 * @property int|null $created_by
 * @property string|null $note
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property-read User $assignee
 * @property-read User|null $creator
 */
#[Fillable(['visit_on', 'location', 'assigned_to', 'created_by', 'note'])]
class MaintenanceVisits extends Model
{
    /** @use HasFactory<MaintenanceVisitsFactory> */
    use HasFactory;

    /** The value a form uses to pick equipment with no office recorded. Stored as a null location. */
    public const NO_OFFICE = '__none__';

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return ['visit_on' => 'date', 'assigned_to' => 'integer', 'created_by' => 'integer'];
    }

    /** @return HasMany<MaintenanceVisitDevices, $this> */
    public function visitDevices(): HasMany
    {
        return $this->hasMany(MaintenanceVisitDevices::class, 'maintenance_visit_id')->orderBy('id');
    }

    /** @return BelongsToMany<Devices, $this> */
    public function devices(): BelongsToMany
    {
        return $this->belongsToMany(Devices::class, 'maintenance_visit_devices', 'maintenance_visit_id', 'device_id')
            ->withPivot('maintenance_log_id')
            ->withTimestamps();
    }

    /** @return BelongsTo<User, $this> */
    public function assignee(): BelongsTo
    {
        return $this->belongsTo(User::class, 'assigned_to');
    }

    /** @return BelongsTo<User, $this> */
    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    /** How many devices the visit holds. */
    public function deviceCount(): int
    {
        return $this->visitDevices->count();
    }

    /** How many of them have been serviced. */
    public function doneCount(): int
    {
        return $this->visitDevices->whereNotNull('maintenance_log_id')->count();
    }

    /**
     * While a serviceable device waits: planned, or missed once the day has passed. Otherwise done, or closed when nothing
     * was serviced on it.
     */
    public function status(): MaintenanceVisitStatus
    {
        $this->loadMissing('visitDevices.device');

        $waiting = $this->visitDevices->contains(
            fn (MaintenanceVisitDevices $row): bool => $row->maintenance_log_id === null
                && ! $row->device->trashed() && ! $row->device->isReadOnly()
        );

        return match (true) {
            ! $waiting && $this->doneCount() === 0 => MaintenanceVisitStatus::Closed,
            ! $waiting => MaintenanceVisitStatus::Done,
            $this->visit_on->lessThan(today()) => MaintenanceVisitStatus::Missed,
            default => MaintenanceVisitStatus::Planned,
        };
    }

    /** Administrators change any visit; everyone else only the ones assigned to them. */
    public function canBeChangedBy(User $user): bool
    {
        return $user->is_admin || $this->assigned_to === $user->id;
    }

    /**
     * Drop the unfinished devices. The visit itself goes too unless some devices were already serviced on it.
     */
    public function remove(): void
    {
        $waitingIds = $this->visitDevices()->whereNull('maintenance_log_id')->pluck('device_id')->all();

        DB::transaction(function () use ($waitingIds): void {
            // Devices first, in id order, as everywhere else.
            Devices::query()->withTrashed()->whereKey($waitingIds)->orderBy('id')->lockForUpdate()->get(['id']);
            $visit = self::query()->lockForUpdate()->findOrFail($this->id);

            if ($visit->visitDevices()->whereNotNull('maintenance_log_id')->lockForUpdate()->exists()) {
                $visit->visitDevices()->whereNull('maintenance_log_id')->delete();
            } else {
                $visit->delete();
            }
        });
    }

    /**
     * Visits with a serviceable device still waiting.
     *
     * @param  Builder<MaintenanceVisits>  $query
     * @return Builder<MaintenanceVisits>
     */
    public function scopeOpen(Builder $query): Builder
    {
        return $query->whereHas('visitDevices', function (Builder $row): void {
            $row->whereNull('maintenance_log_id')->whereHas('device', fn (Builder $device) => $device->serviceable());
        });
    }

    /**
     * Open visits whose day has passed.
     *
     * @param  Builder<MaintenanceVisits>  $query
     * @return Builder<MaintenanceVisits>
     */
    public function scopeMissed(Builder $query): Builder
    {
        return $query->open()->whereDate('visit_on', '<', today());
    }
}
