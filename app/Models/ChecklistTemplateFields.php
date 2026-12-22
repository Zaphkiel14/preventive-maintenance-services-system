<?php

namespace App\Models;

use App\Enums\ChecklistFieldSource;
use App\Enums\PrintColumn;
use Database\Factories\ChecklistTemplateFieldsFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * A header field printed above the sections, such as the computer name.
 *
 * @property int $id
 * @property int $checklist_template_id
 * @property int $sort_order
 * @property PrintColumn $print_column
 * @property string $label
 * @property ChecklistFieldSource $source
 * @property-read ChecklistTemplates $checklistTemplate
 */
#[Fillable(['checklist_template_id', 'sort_order', 'print_column', 'label', 'source'])]
class ChecklistTemplateFields extends Model
{
    /** @use HasFactory<ChecklistTemplateFieldsFactory> */
    use HasFactory;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'sort_order' => 'integer',
            'print_column' => PrintColumn::class,
            'source' => ChecklistFieldSource::class,
        ];
    }

    /** @return BelongsTo<ChecklistTemplates, $this> */
    public function checklistTemplate(): BelongsTo
    {
        return $this->belongsTo(ChecklistTemplates::class, 'checklist_template_id');
    }
}
