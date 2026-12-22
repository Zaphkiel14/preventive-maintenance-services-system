<?php

namespace App\Models;

use App\Enums\DocumentBody;
use App\Support\DocumentLogo;
use Database\Factories\DocumentTemplatesFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Throwable;

/**
 * How a checklist prints: the layout and the letterhead. Editing one changes every checklist and log that uses it.
 *
 * @property int $id
 * @property string $name
 * @property DocumentBody $body
 * @property string $entity_name
 * @property string|null $entity_address
 * @property string|null $service_line
 * @property string|null $logo
 */
#[Fillable(['name', 'body', 'entity_name', 'entity_address', 'service_line', 'logo'])]
class DocumentTemplates extends Model
{
    /** @use HasFactory<DocumentTemplatesFactory> */
    use HasFactory;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'body' => DocumentBody::class,
        ];
    }

    /** @return HasMany<ChecklistTemplates, $this> */
    public function checklistTemplates(): HasMany
    {
        return $this->hasMany(ChecklistTemplates::class, 'document_template_id');
    }

    /** The logo to print: this template's, else the bundled seal. */
    public function logoDataUri(): ?string
    {
        return DocumentLogo::dataUri($this->logo);
    }

    /** Copy every value, with its own logo file, under a free "(copy)" name. */
    public function duplicate(): self
    {
        $logo = DocumentLogo::copy($this->logo);

        try {
            return self::query()->create([
                ...$this->only(['body', 'entity_name', 'entity_address', 'service_line']),
                'name' => $this->copyName(),
                'logo' => $logo,
            ]);
        } catch (Throwable $exception) {
            DocumentLogo::delete($logo);

            throw $exception;
        }
    }

    /**
     * Delete the template and its logo, unless a checklist version uses it. The foreign key refuses it too, so a
     * checklist choosing it at the same moment also keeps it.
     */
    public function deleteIfUnused(): bool
    {
        try {
            $logo = DB::transaction(function (): string|false|null {
                $template = self::query()->lockForUpdate()->whereKey($this->getKey())->firstOrFail();

                if ($template->checklistTemplates()->exists()) {
                    return false;
                }

                $template->delete();

                return $template->logo;
            });
        } catch (QueryException $exception) {
            // 23000 / 23503: the foreign key refused it.
            if (! in_array((string) $exception->getCode(), ['23000', '23503'], true)) {
                throw $exception;
            }

            return false;
        }

        if ($logo === false) {
            return false;
        }

        DocumentLogo::delete($logo);

        return true;
    }

    private function copyName(): string
    {
        $number = 1;

        do {
            $suffix = $number === 1 ? ' (copy)' : " (copy {$number})";
            $name = Str::substr($this->name, 0, 100 - Str::length($suffix)).$suffix;
            $number++;
        } while (self::query()->where('name', $name)->exists());

        return $name;
    }
}
