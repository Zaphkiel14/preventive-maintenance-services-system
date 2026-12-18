<?php

namespace App\Models;

use App\Enums\ChecklistResponseType;
use Database\Factories\MaintenanceLogItemsFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * A checklist answer. The label and response type are copied from the template item so later template edits do not rewrite history.
 *
 * @property int $id
 * @property int $maintenance_log_id
 * @property int|null $checklist_template_item_id
 * @property string $label
 * @property ChecklistResponseType $response_type
 * @property string|null $response
 * @property bool|null $is_passed
 * @property string|null $remarks
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property-read MaintenanceLogs $maintenanceLog
 */
#[Fillable([
    'maintenance_log_id', 'checklist_template_item_id', 'label', 'response_type', 'response', 'is_passed', 'remarks',
])]
class MaintenanceLogItems extends Model
{
    /** @use HasFactory<MaintenanceLogItemsFactory> */
    use HasFactory;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'response_type' => ChecklistResponseType::class,
            'is_passed' => 'boolean',
        ];
    }

    /** @return BelongsTo<MaintenanceLogs, $this> */
    public function maintenanceLog(): BelongsTo
    {
        return $this->belongsTo(MaintenanceLogs::class, 'maintenance_log_id');
    }

    /** @return BelongsTo<ChecklistTemplateItems, $this> */
    public function checklistTemplateItem(): BelongsTo
    {
        return $this->belongsTo(ChecklistTemplateItems::class, 'checklist_template_item_id');
    }
}
