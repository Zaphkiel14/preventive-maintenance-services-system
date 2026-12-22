<?php

namespace App\Livewire\Forms;

use App\Enums\ChecklistAnswer;
use App\Enums\ChecklistFieldSource;
use App\Enums\ChecklistResponseType;
use App\Enums\DeviceCondition;
use App\Enums\MaintenanceActionType;
use App\Enums\MaintenanceBlocker;
use App\Enums\MaintenanceFrequency;
use App\Enums\MaintenanceLogStatus;
use App\Models\ChecklistTemplates;
use App\Models\Devices;
use App\Models\MaintenanceLogItems;
use App\Models\MaintenanceLogs;
use Carbon\CarbonImmutable;
use Closure;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Locked;
use Livewire\Form;

/**
 * Starts, saves and completes a maintenance log. Only the performer can change a draft, and a completed log is
 * never changed again. Errors that belong to no field use the key `form.blocked`.
 */
class MaintenanceLogForm extends Form
{
    #[Locked]
    public ?int $deviceId = null;

    #[Locked]
    public ?int $logId = null;

    /**
     * Date and time finished, local, as <x-datetime-picker> sends it (Y-m-d\TH:i). Left empty, it becomes the moment the
     * log is completed.
     */
    public string $performed_at = '';

    /** Date and time started, in the same format. */
    public string $started_at = '';

    public string $conducted_by_position = '';

    public string $verified_by_name = '';

    public string $verified_by_position = '';

    /**
     * The typed header fields, keyed by maintenance log field id. The two date fields are not here: they are
     * `started_at` and `performed_at`.
     *
     * @var array<int, string|null>
     */
    public array $fields = [];

    /** A DeviceCondition value. */
    public string $condition_after = '';

    public string $remarks = '';

    /**
     * The answers, keyed by maintenance log item id. `response` is a ChecklistAnswer value for items with choices,
     * a number or text otherwise.
     *
     * @var array<int, array{response: string|null, remarks: string|null}>
     */
    public array $answers = [];

    /**
     * The actions taken, in order. `action_type` is a MaintenanceActionType value.
     *
     * @var array<int, array{action_type: string, description: string|null, parts_used: string|null}>
     */
    public array $actions = [];

    public function initialize(Devices $device): void
    {
        $this->reset();
        $this->resetValidation();
        $this->deviceId = $device->id;
    }

    public function load(MaintenanceLogs $log): void
    {
        $this->resetValidation();
        $this->logId = $log->id;
        $this->deviceId = $log->device_id;
        $this->performed_at = $log->performed_at?->format('Y-m-d\TH:i') ?? '';
        $this->condition_after = $log->condition_after->value ?? '';
        $this->remarks = $log->remarks ?? '';
        $this->started_at = ($log->started_at ?? $log->created_at ?? now())->format('Y-m-d\TH:i');
        $this->conducted_by_position = $log->conducted_by_position ?? auth()->user()->position ?? '';
        $this->verified_by_name = $log->verified_by_name ?? '';
        $this->verified_by_position = $log->verified_by_position ?? '';

        $this->fields = [];

        foreach ($log->fields as $field) {
            if ($field->source->isStored()) {
                $this->fields[$field->id] = $field->value;
            }
        }

        $this->answers = [];

        foreach ($log->items as $item) {
            $this->answers[$item->id] = ['response' => $item->response, 'remarks' => $item->remarks];
        }

        $this->actions = $log->actions->map(fn ($action): array => [
            'action_type' => $action->action_type->value,
            'description' => $action->description,
            'parts_used' => $action->parts_used,
        ])->values()->all();
    }

    public function addAction(): void
    {
        $this->actions[] = ['action_type' => MaintenanceActionType::Cleaned->value, 'description' => null, 'parts_used' => null];
    }

    public function removeAction(int $index): void
    {
        unset($this->actions[$index]);
        $this->actions = array_values($this->actions);
    }

    /**
     * Without a log yet: start one (a Draft on the device's active checklist, performed by the signed-in user), or
     * resume that user's existing draft for the device. With a log: save the draft as it stands, leniently.
     */
    public function store(): MaintenanceLogs
    {
        if ($this->logId === null) {
            return $this->start();
        }

        $log = $this->editableLog();
        $this->validate($this->rulesFor($log, strict: false));

        DB::transaction(fn () => $this->persist($log));

        return $log->refresh();
    }

    /**
     * Finish the log: every required answer, the condition after and the start time are needed; an empty finish time
     * becomes now. Sets the status, the next due date from the checklist's frequency, and the device's next maintenance date, in one transaction.
     */
    public function complete(): MaintenanceLogs
    {
        $log = $this->editableLog();
        $this->validate($this->rulesFor($log, strict: true));

        return DB::transaction(function (): MaintenanceLogs {
            $log = $this->editableLog(lock: true);
            $device = Devices::query()->findOrFail($log->device_id);

            if (! $device->isLoggable()) {
                throw ValidationException::withMessages(['form.blocked' => __('Maintenance can no longer be logged on this equipment.')]);
            }

            $this->persist($log);

            // To the minute, like the start time, so a log finished in the minute it started is not "before" it.
            $performedAt = $this->performed_at === '' ? CarbonImmutable::now()->startOfMinute() : CarbonImmutable::parse($this->performed_at);
            $frequency = $log->checklistTemplate->frequency ?? $device->resolvedEquipmentType()->default_frequency ?? MaintenanceFrequency::Quarterly;
            $nextDue = $frequency->addTo($performedAt)->toDateString();

            $log->update([
                'status' => MaintenanceLogStatus::Completed,
                'performed_at' => $performedAt,
                'next_due_on' => $nextDue,
                'conducted_by_name' => $log->performer->name,
            ]);

            // A log entered late must not pull the due date back past a more recent completed one.
            $hasLaterLog = MaintenanceLogs::query()->completed()->where('device_id', $device->id)->where('performed_at', '>', $performedAt)->exists();

            if (! $hasLaterLog) {
                $device->update(['next_maintenance_due_on' => $nextDue]);
            }

            return $log->refresh();
        });
    }

    private function start(): MaintenanceLogs
    {
        $device = Devices::query()->findOrFail($this->deviceId);

        $existing = MaintenanceLogs::query()->draft()->where('device_id', $device->id)->where('performed_by', auth()->id())->first();

        if ($existing !== null) {
            return $existing;
        }

        $blocker = $device->maintenanceBlocker();
        $template = $device->activeChecklist();

        if ($blocker !== null || $template === null) {
            throw ValidationException::withMessages(['form.blocked' => ($blocker ?? MaintenanceBlocker::NoChecklist)->label()]);
        }

        return DB::transaction(function () use ($device, $template): MaintenanceLogs {
            $log = MaintenanceLogs::query()->create([
                'device_id' => $device->id,
                'checklist_template_id' => $template->id,
                'performed_by' => auth()->id(),
                'started_at' => now(),
                'status' => MaintenanceLogStatus::Draft,
            ]);

            $this->copyFields($template, $device, $log);

            foreach ($template->items as $item) {
                $log->items()->create([
                    'checklist_template_item_id' => $item->id,
                    'label' => $item->label,
                    'response_type' => $item->response_type,
                ]);
            }

            return $log;
        });
    }

    /** Copy the checklist's header fields onto a new log, prefilled from the device and its last completed log. */
    private function copyFields(ChecklistTemplates $template, Devices $device, MaintenanceLogs $log): void
    {
        $previous = MaintenanceLogs::query()->completed()->where('device_id', $device->id)
            ->latest('performed_at')->latest('id')->first();

        $previousText = $previous?->fields()->where('source', ChecklistFieldSource::Text)->pluck('value', 'label');

        foreach ($template->fields as $field) {
            $log->fields()->create([
                'checklist_template_field_id' => $field->id,
                'print_column' => $field->print_column,
                'label' => $field->label,
                'source' => $field->source,
                'value' => match ($field->source) {
                    ChecklistFieldSource::DeviceModel => $device->brandAndModel(),
                    ChecklistFieldSource::DeviceSerial => $device->serial_number,
                    ChecklistFieldSource::Text => $previousText?->get($field->label),
                    ChecklistFieldSource::StartedAt, ChecklistFieldSource::FinishedAt => null,
                },
            ]);
        }
    }

    /** The log being edited, only if the signed-in user owns it and it is still a draft. */
    private function editableLog(bool $lock = false): MaintenanceLogs
    {
        $query = MaintenanceLogs::query()->with(['items.checklistTemplateItem', 'fields', 'checklistTemplate', 'performer']);

        $log = ($lock ? $query->lockForUpdate() : $query)->findOrFail($this->logId);

        abort_unless($log->performed_by === auth()->id(), 403);

        if ($log->status === MaintenanceLogStatus::Completed) {
            throw ValidationException::withMessages(['form.blocked' => __('This log is completed and can no longer be changed.')]);
        }

        return $log;
    }

    /**
     * @return array<string, mixed>
     */
    private function rulesFor(MaintenanceLogs $log, bool $strict): array
    {
        $presence = $strict ? 'required' : 'nullable';

        $rules = [
            'started_at' => [$presence, 'date', 'before_or_equal:now'],
            'performed_at' => ['nullable', 'date', 'before_or_equal:now', $this->notBeforeStart()],
            'conducted_by_position' => ['nullable', 'string', 'max:255'],
            'verified_by_name' => ['nullable', 'string', 'max:255'],
            'verified_by_position' => ['nullable', 'string', 'max:255'],
            'condition_after' => [$presence, Rule::enum(DeviceCondition::class)],
            'remarks' => ['nullable', 'string', 'max:2000'],
        ];

        foreach ($log->items as $item) {
            $required = $strict && ($item->checklistTemplateItem->is_required ?? false);

            $rules["answers.{$item->id}.response"] = [$required ? 'required' : 'nullable', ...$this->responseRules($item->response_type)];
            $rules["answers.{$item->id}.remarks"] = ['nullable', 'string', 'max:1000'];
        }

        foreach ($log->fields as $field) {
            if ($field->source->isStored()) {
                $rules["fields.{$field->id}"] = ['nullable', 'string', 'max:500'];
            }
        }

        foreach (array_keys($this->actions) as $index) {
            $isOther = ($this->actions[$index]['action_type']) === MaintenanceActionType::Other->value;

            $rules["actions.{$index}.action_type"] = ['required', Rule::enum(MaintenanceActionType::class)];
            $rules["actions.{$index}.description"] = [$isOther ? 'required' : 'nullable', 'string', 'max:1000'];
            $rules["actions.{$index}.parts_used"] = ['nullable', 'string', 'max:1000'];
        }

        return $rules;
    }

    /** The finish time may not be earlier than the start time. */
    private function notBeforeStart(): Closure
    {
        return function (string $attribute, mixed $value, Closure $fail): void {
            $finished = strtotime((string) $value);
            $started = strtotime($this->started_at);

            if ($finished !== false && $started !== false && $finished < $started) {
                $fail(__("Date & time finished can't be before the start."));
            }
        };
    }

    /**
     * @return list<mixed>
     */
    private function responseRules(ChecklistResponseType $type): array
    {
        return match ($type) {
            ChecklistResponseType::PassFail, ChecklistResponseType::YesNo,
            ChecklistResponseType::ComponentStatus, ChecklistResponseType::TaskDone => [Rule::in(array_map(fn (ChecklistAnswer $answer): string => $answer->value, ChecklistAnswer::forType($type)))],
            ChecklistResponseType::Number => ['numeric', 'between:-999999999,999999999'],
            ChecklistResponseType::Text => ['string', 'max:1000'],
        };
    }

    /** Write the form to the log: fields, answers (with is_passed derived here) and actions. */
    private function persist(MaintenanceLogs $log): void
    {
        $log->update([
            'performed_at' => $this->performed_at === '' ? null : CarbonImmutable::parse($this->performed_at),
            'started_at' => $this->started_at === '' ? $log->started_at : CarbonImmutable::parse($this->started_at),
            'condition_after' => DeviceCondition::tryFrom($this->condition_after),
            'remarks' => $this->nullable($this->remarks),
            'conducted_by_position' => $this->nullable($this->conducted_by_position),
            'verified_by_name' => $this->nullable($this->verified_by_name),
            'verified_by_position' => $this->nullable($this->verified_by_position),
        ]);

        foreach ($log->fields as $field) {
            if ($field->source->isStored()) {
                $field->update(['value' => $this->nullable($this->fields[$field->id] ?? null)]);
            }
        }

        /** @var MaintenanceLogItems $item */
        foreach ($log->items as $item) {
            $response = $this->nullable($this->answers[$item->id]['response'] ?? null);

            $item->update([
                'response' => $response,
                'is_passed' => $this->isPassed($item->response_type, $response),
                'remarks' => $this->nullable($this->answers[$item->id]['remarks'] ?? null),
            ]);
        }

        $log->actions()->delete();

        foreach ($this->actions as $action) {
            $log->actions()->create([
                'action_type' => $action['action_type'],
                'description' => $this->nullable($action['description'] ?? null),
                'parts_used' => $this->nullable($action['parts_used'] ?? null),
            ]);
        }
    }

    /** Derived on the server: only answers with choices say passed or failed; N/A says neither. */
    private function isPassed(ChecklistResponseType $type, ?string $response): ?bool
    {
        if ($response === null || ! $type->hasChoices()) {
            return null;
        }

        return ChecklistAnswer::tryFrom($response)?->isPassing();
    }

    private function nullable(?string $value): ?string
    {
        $value = trim((string) $value);

        return $value === '' ? null : $value;
    }
}
