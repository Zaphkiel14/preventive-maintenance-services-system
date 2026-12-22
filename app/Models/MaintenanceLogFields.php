<?php

namespace App\Models;

use App\Enums\ChecklistFieldSource;
use App\Enums\PrintColumn;
use Database\Factories\MaintenanceLogFieldsFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * A header value on a log. The label, column and source are copied from the template field so later edits do not rewrite history.
 *
 * @property int $id
 * @property int $maintenance_log_id
 * @property int|null $checklist_template_field_id
 * @property PrintColumn $print_column
 * @property string $label
 * @property ChecklistFieldSource $source
 * @property string|null $value
 * @property-read MaintenanceLogs $maintenanceLog
 */
#[Fillable(['maintenance_log_id', 'checklist_template_field_id', 'print_column', 'label', 'source', 'value'])]
class MaintenanceLogFields extends Model
{
    /** @use HasFactory<MaintenanceLogFieldsFactory> */
    use HasFactory;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'print_column' => PrintColumn::class,
            'source' => ChecklistFieldSource::class,
        ];
    }

    /** @return BelongsTo<MaintenanceLogs, $this> */
    public function maintenanceLog(): BelongsTo
    {
        return $this->belongsTo(MaintenanceLogs::class, 'maintenance_log_id');
    }

    /** @return BelongsTo<ChecklistTemplateFields, $this> */
    public function checklistTemplateField(): BelongsTo
    {
        return $this->belongsTo(ChecklistTemplateFields::class, 'checklist_template_field_id');
    }
}
