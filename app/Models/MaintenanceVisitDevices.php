<?php

namespace App\Models;

use Database\Factories\MaintenanceVisitDevicesFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * One device on a planned visit.
 *
 * @property int $id
 * @property int $maintenance_visit_id
 * @property int $device_id
 * @property int|null $maintenance_log_id The scheduled maintenance that serviced it; null while waiting.
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property-read MaintenanceVisits $visit
 * @property-read Devices $device
 * @property-read MaintenanceLogs|null $maintenanceLog
 */
#[Fillable(['maintenance_visit_id', 'device_id', 'maintenance_log_id'])]
class MaintenanceVisitDevices extends Model
{
    /** @use HasFactory<MaintenanceVisitDevicesFactory> */
    use HasFactory;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return ['maintenance_visit_id' => 'integer', 'device_id' => 'integer', 'maintenance_log_id' => 'integer'];
    }

    /** @return BelongsTo<MaintenanceVisits, $this> */
    public function visit(): BelongsTo
    {
        return $this->belongsTo(MaintenanceVisits::class, 'maintenance_visit_id');
    }

    /** @return BelongsTo<Devices, $this> */
    public function device(): BelongsTo
    {
        return $this->belongsTo(Devices::class, 'device_id')->withTrashed();
    }

    /** @return BelongsTo<MaintenanceLogs, $this> */
    public function maintenanceLog(): BelongsTo
    {
        return $this->belongsTo(MaintenanceLogs::class, 'maintenance_log_id');
    }
}
