<?php

namespace App\Models;

use App\Enums\PrintColumn;
use Database\Factories\ChecklistTemplateSectionsFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * One printed block of a checklist: a heading, its column titles and the items under it.
 *
 * @property int $id
 * @property int $checklist_template_id
 * @property int $sort_order
 * @property PrintColumn $print_column
 * @property string $title
 * @property string|null $subtitle
 * @property string|null $item_heading
 * @property string $status_heading
 * @property string $remarks_heading
 * @property-read ChecklistTemplates $checklistTemplate
 */
#[Fillable(['checklist_template_id', 'sort_order', 'print_column', 'title', 'subtitle', 'item_heading', 'status_heading', 'remarks_heading'])]
class ChecklistTemplateSections extends Model
{
    /** @use HasFactory<ChecklistTemplateSectionsFactory> */
    use HasFactory;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'sort_order' => 'integer',
            'print_column' => PrintColumn::class,
        ];
    }

    /** @return BelongsTo<ChecklistTemplates, $this> */
    public function checklistTemplate(): BelongsTo
    {
        return $this->belongsTo(ChecklistTemplates::class, 'checklist_template_id');
    }

    /** @return HasMany<ChecklistTemplateItems, $this> */
    public function items(): HasMany
    {
        return $this->hasMany(ChecklistTemplateItems::class, 'section_id')->orderBy('sort_order')->orderBy('id');
    }
}
