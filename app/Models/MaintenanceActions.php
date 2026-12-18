<?php

namespace App\Models;

use App\Enums\MaintenanceActionType;
use Database\Factories\MaintenanceActionsFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property int $maintenance_log_id
 * @property MaintenanceActionType $action_type
 * @property string|null $description
 * @property string|null $parts_used
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property-read MaintenanceLogs $maintenanceLog
 */
#[Fillable(['maintenance_log_id', 'action_type', 'description', 'parts_used'])]
class MaintenanceActions extends Model
{
    /** @use HasFactory<MaintenanceActionsFactory> */
    use HasFactory;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'action_type' => MaintenanceActionType::class,
        ];
    }

    /** @return BelongsTo<MaintenanceLogs, $this> */
    public function maintenanceLog(): BelongsTo
    {
        return $this->belongsTo(MaintenanceLogs::class, 'maintenance_log_id');
    }
}
