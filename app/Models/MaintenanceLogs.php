<?php

namespace App\Models;

use App\Enums\DeviceCondition;
use App\Enums\MaintenanceLogStatus;
use Database\Factories\MaintenanceLogsFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

/**
 * One maintenance visit to a device, with its checklist answers and the actions taken.
 *
 * @property int $id
 * @property int $device_id
 * @property int|null $checklist_template_id
 * @property int $performed_by
 * @property Carbon|null $performed_at
 * @property MaintenanceLogStatus $status
 * @property DeviceCondition|null $condition_after
 * @property string|null $remarks
 * @property Carbon|null $next_due_on
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property-read Devices $device
 * @property-read User $performer
 */
#[Fillable([
    'device_id', 'checklist_template_id', 'performed_by', 'performed_at', 'status', 'condition_after', 'remarks',
    'next_due_on',
])]
class MaintenanceLogs extends Model
{
    /** @use HasFactory<MaintenanceLogsFactory> */
    use HasFactory;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'performed_at' => 'datetime',
            'status' => MaintenanceLogStatus::class,
            'condition_after' => DeviceCondition::class,
            'next_due_on' => 'date',
        ];
    }

    /** @return BelongsTo<Devices, $this> */
    public function device(): BelongsTo
    {
        return $this->belongsTo(Devices::class, 'device_id')->withTrashed();
    }

    /** @return BelongsTo<ChecklistTemplates, $this> */
    public function checklistTemplate(): BelongsTo
    {
        return $this->belongsTo(ChecklistTemplates::class, 'checklist_template_id');
    }

    /** @return BelongsTo<User, $this> */
    public function performer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'performed_by');
    }

    /** @return HasMany<MaintenanceLogItems, $this> */
    public function items(): HasMany
    {
        return $this->hasMany(MaintenanceLogItems::class, 'maintenance_log_id')->orderBy('id');
    }

    /** @return HasMany<MaintenanceActions, $this> */
    public function actions(): HasMany
    {
        return $this->hasMany(MaintenanceActions::class, 'maintenance_log_id');
    }

    /**
     * @param  Builder<MaintenanceLogs>  $query
     * @return Builder<MaintenanceLogs>
     */
    public function scopeCompleted(Builder $query): Builder
    {
        return $query->where('status', MaintenanceLogStatus::Completed);
    }

    /**
     * @param  Builder<MaintenanceLogs>  $query
     * @return Builder<MaintenanceLogs>
     */
    public function scopeDraft(Builder $query): Builder
    {
        return $query->where('status', MaintenanceLogStatus::Draft);
    }
}
