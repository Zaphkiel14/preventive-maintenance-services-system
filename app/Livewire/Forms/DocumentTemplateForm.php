<?php

namespace App\Livewire\Forms;

use App\Enums\DocumentBody;
use App\Models\DocumentTemplates;
use App\Support\DocumentLogo;
use Closure;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Locked;
use Livewire\Form;
use Throwable;

class DocumentTemplateForm extends Form
{
    private const MAX_LOGO_SIDE = 2000;

    #[Locked]
    public ?int $id = null;

    public string $name = '';

    /** A DocumentBody value. */
    public string $body = '';

    public string $entity_name = '';

    public string $entity_address = '';

    public string $service_line = '';

    /**
     * A new logo waiting to be saved.
     *
     * @var UploadedFile|null
     */
    public $logo = null;

    /** Drop the template's own logo when saving. */
    public bool $use_default_logo = false;

    public function initialize(): void
    {
        $this->reset();
        $this->resetValidation();
        $this->body = DocumentBody::ComputerMaintenanceLegacy->value;
    }

    public function load(DocumentTemplates $template): void
    {
        $this->initialize();
        $this->id = $template->id;
        $this->name = $template->name;
        $this->body = $template->body->value;
        $this->entity_name = $template->entity_name;
        $this->entity_address = $template->entity_address ?? '';
        $this->service_line = $template->service_line ?? '';
    }

    /**
     * @return array<string, mixed>
     */
    protected function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:100', Rule::unique(DocumentTemplates::class, 'name')->ignore($this->id)],
            'body' => ['required', Rule::enum(DocumentBody::class)],
            'entity_name' => ['required', 'string', 'max:150'],
            'entity_address' => ['nullable', 'string', 'max:150'],
            'service_line' => ['nullable', 'string', 'max:150'],
            'logo' => ['nullable', 'bail', 'file', 'mimes:png,jpg,jpeg', 'max:2048', $this->readableImage()],
            'use_default_logo' => ['boolean'],
        ];
    }

    /** Create or update the template. A new logo gets its own file, and the one it replaces is removed. */
    public function store(): DocumentTemplates
    {
        $validated = $this->validate();
        $newLogo = $this->logo === null ? null : DocumentLogo::store((string) $this->logo->get());

        $values = [
            'name' => trim($validated['name']),
            'body' => $validated['body'],
            'entity_name' => trim($validated['entity_name']),
            'entity_address' => $this->nullable($validated['entity_address'] ?? null),
            'service_line' => $this->nullable($validated['service_line'] ?? null),
        ];

        try {
            [$template, $replaced] = DB::transaction(function () use ($values, $newLogo): array {
                if ($this->id === null) {
                    return [DocumentTemplates::query()->create([...$values, 'logo' => $newLogo]), null];
                }

                $template = DocumentTemplates::query()->lockForUpdate()->findOrFail($this->id);
                $previous = $template->logo;
                $logo = $newLogo ?? ($this->use_default_logo ? null : $previous);
                $template->update([...$values, 'logo' => $logo]);

                return [$template, $logo === $previous ? null : $previous];
            });
        } catch (Throwable $exception) {
            DocumentLogo::delete($newLogo);

            throw $exception;
        }

        DocumentLogo::delete($replaced);
        $this->load($template);

        return $template;
    }

    /** A PNG or JPEG by content, within the size limit, that can actually be decoded (dompdf must be able to draw it). */
    private function readableImage(): Closure
    {
        return function (string $attribute, mixed $value, Closure $fail): void {
            $contents = $value instanceof UploadedFile ? (string) $value->get() : '';
            $size = DocumentLogo::imageType($contents) === null ? false : getimagesizefromstring($contents);

            if ($size === false) {
                $fail(__('The logo must be a PNG or JPG image.'));

                return;
            }

            [$width, $height] = $size;

            if ($width > self::MAX_LOGO_SIDE || $height > self::MAX_LOGO_SIDE) {
                $fail(__('The logo may be at most :max by :max pixels.', ['max' => self::MAX_LOGO_SIDE]));

                return;
            }

            if (function_exists('imagecreatefromstring') && @imagecreatefromstring($contents) === false) {
                $fail(__('The logo file is damaged and cannot be read.'));
            }
        };
    }

    private function nullable(?string $value): ?string
    {
        $value = trim((string) $value);

        return $value === '' ? null : $value;
    }
}
