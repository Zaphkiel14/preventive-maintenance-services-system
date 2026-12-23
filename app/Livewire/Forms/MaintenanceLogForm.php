<?php

namespace App\Livewire\Forms;

use App\Enums\ChecklistAnswer;
use App\Enums\ChecklistFieldSource;
use App\Enums\ChecklistResponseType;
use App\Enums\DeviceCondition;
use App\Enums\MaintenanceActionType;
use App\Enums\MaintenanceBlocker;
use App\Enums\MaintenanceKind;
use App\Enums\MaintenanceLogStatus;
use App\Models\ChecklistTemplates;
use App\Models\Devices;
use App\Models\MaintenanceLogItems;
use App\Models\MaintenanceLogs;
use App\Models\MaintenanceVisitDevices;
use App\Services\MaintenanceSchedule;
use Carbon\CarbonImmutable;
use Closure;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Locked;
use Livewire\Form;

/**
 * Starts, saves, sets aside, takes over, cancels and completes a maintenance log. A device has one unfinished log at most. Only
 * its performer can change it, and a completed or cancelled log is never changed again. Errors that belong to no field use the key
 * `form.blocked`.
 */
class MaintenanceLogForm extends Form
{
    #[Locked]
    public ?int $deviceId = null;

    #[Locked]
    public ?int $logId = null;

    /** A MaintenanceKind value, used when starting; empty for the default. */
    public string $kind = '';

    /** The completed log a follow-up is opened from; the latest completed one when null. */
    public ?int $follow_up_of_id = null;

    /** Why the maintenance is set aside. */
    public string $pending_reason = '';

    /** Why an administrator calls the maintenance off. */
    public string $cancelled_reason = '';

    /**
     * Date and time finished, local, as <x-datetime-picker> sends it (Y-m-d\TH:i). Left empty, it becomes the moment the
     * log is completed. The picker sends null when empty, so both dates must accept it: Livewire unsets a property that
     * can't, and the next request then fails.
     */
    public ?string $performed_at = '';

    /** Date and time started, in the same format. */
    public ?string $started_at = '';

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

    /** @return array<string, string> */
    public function validationAttributes(): array
    {
        return ['pending_reason' => __('reason'), 'cancelled_reason' => __('reason')];
    }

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
        $this->pending_reason = $log->pending_reason ?? '';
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

    /**
     * Give the unanswered choice items among these their good answer, in the form only: nothing is saved. Ids that are
     * not items of this log are ignored, and answers already there are left as they are.
     *
     * @param  list<int>  $itemIds
     * @return int how many were answered
     */
    public function answerUnanswered(array $itemIds): int
    {
        $filled = 0;

        foreach ($this->editableLog()->items->whereIn('id', $itemIds) as $item) {
            $good = ChecklistAnswer::good($item->response_type);

            if ($good === null || filled($this->answers[$item->id]['response'] ?? null)) {
                continue;
            }

            $this->answers[$item->id] = ['response' => $good->value, 'remarks' => $this->answers[$item->id]['remarks'] ?? $item->remarks];
            $filled++;
        }

        return $filled;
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
     * Without a log yet: start one on the device's active checklist, performed by the signed-in user, or resume that
     * user's unfinished log for the device. With a log: save it as it stands, leniently; the status stays, and a pending
     * one still needs its reason.
     */
    public function store(): MaintenanceLogs
    {
        if ($this->logId === null) {
            return $this->start();
        }

        $log = $this->editableLog();
        $this->validate($this->rulesFor($log, strict: false) + $this->pendingReasonRules(required: $log->status === MaintenanceLogStatus::Pending), [], $this->attributeNames($log));

        return DB::transaction(function (): MaintenanceLogs {
            $log = $this->editableLog(lock: true);
            $this->persist($log);

            // Kept on a log still in progress too, so a reason typed before "Save progress" isn't lost.
            $log->update(['pending_reason' => $this->nullable($this->pending_reason)]);

            return $log->refresh();
        });
    }

    /** Save what is filled in, leniently, and set the log aside with a reason. */
    public function markPending(): MaintenanceLogs
    {
        $log = $this->editableLog();
        $this->validate($this->rulesFor($log, strict: false) + $this->pendingReasonRules(required: true), [], $this->attributeNames($log));

        return DB::transaction(function (): MaintenanceLogs {
            $log = $this->editableLog(lock: true);
            $this->persist($log);
            $log->update([
                'status' => MaintenanceLogStatus::Pending,
                'pending_reason' => trim($this->pending_reason),
                // Saving it as pending again keeps the day it first stalled.
                'pending_at' => $log->status === MaintenanceLogStatus::Pending ? $log->pending_at : now(),
            ]);

            return $log->refresh();
        });
    }

    /** Anyone may take over a pending log; only an admin one still in progress. */
    public function canTakeOver(MaintenanceLogs $log): bool
    {
        return $log->performed_by !== auth()->id() && match ($log->status) {
            MaintenanceLogStatus::Pending => true,
            MaintenanceLogStatus::Draft => Gate::allows('manage-maintenance-setup'),
            MaintenanceLogStatus::Completed, MaintenanceLogStatus::Cancelled => false,
        };
    }

    /** Make the signed-in user the performer of an unfinished log. */
    public function takeOver(int $logId): MaintenanceLogs
    {
        return DB::transaction(function () use ($logId): MaintenanceLogs {
            $log = MaintenanceLogs::query()->lockForUpdate()->findOrFail($logId);

            abort_unless($this->canTakeOver($log), 403);

            // The position belongs to the previous performer; the edit page fills in the new one's.
            $log->update(['performed_by' => auth()->id(), 'conducted_by_position' => null]);

            return $log;
        });
    }

    /** Only an administrator may cancel, and only pending work. */
    public function canCancel(MaintenanceLogs $log): bool
    {
        return $log->status === MaintenanceLogStatus::Pending && Gate::allows('manage-maintenance-setup');
    }

    /**
     * Call off pending work, for example on a unit since returned or disposed of. It keeps its answers, reason and
     * performer and never touches the schedule, so it works even when the device can no longer be serviced.
     */
    public function cancel(int $logId): MaintenanceLogs
    {
        abort_unless($this->canCancel(MaintenanceLogs::query()->findOrFail($logId)), 403);

        $this->cancelled_reason = trim($this->cancelled_reason);
        $this->validate(['cancelled_reason' => ['required', 'string', 'max:1000']]);

        return DB::transaction(function () use ($logId): MaintenanceLogs {
            $log = MaintenanceLogs::query()->lockForUpdate()->findOrFail($logId);

            abort_unless($this->canCancel($log), 403);

            $log->update([
                'status' => MaintenanceLogStatus::Cancelled,
                'cancelled_reason' => $this->cancelled_reason,
                'cancelled_at' => now(),
                'cancelled_by' => auth()->id(),
            ]);

            return $log;
        });
    }

    /**
     * Finish the log: every required answer, the condition after and the start time are needed; an empty finish time
     * becomes now. Sets the status, and moves the device's due date as MaintenanceSchedule decides, in one transaction.
     */
    public function complete(): MaintenanceLogs
    {
        $log = $this->editableLog();
        $this->validate($this->rulesFor($log, strict: true), [], $this->attributeNames($log));

        return DB::transaction(function () use ($log): MaintenanceLogs {
            // The device first, as when starting, so the two can't deadlock.
            $device = Devices::query()->lockForUpdate()->findOrFail($log->device_id);
            $log = $this->editableLog(lock: true);

            if (! $device->isLoggable()) {
                throw ValidationException::withMessages(['form.blocked' => __('Maintenance can no longer be logged on this equipment.')]);
            }

            $this->persist($log);

            // To the minute, like the start time, so a log finished in the minute it started is not "before" it.
            $performedAt = blank($this->performed_at) ? CarbonImmutable::now()->startOfMinute() : CarbonImmutable::parse($this->performed_at);
            $dueBefore = $device->next_maintenance_due_on?->toDateString();
            $firstService = $device->isNeverServiced();
            $nextDue = app(MaintenanceSchedule::class)->recordCompletion($device, $log->kind, $performedAt);

            $log->update([
                'status' => MaintenanceLogStatus::Completed,
                'performed_at' => $performedAt,
                'next_due_on' => $nextDue?->toDateString(),
                'conducted_by_name' => $log->performer->name,
            ]);

            // Only a scheduled service that counted towards the schedule settles a planned visit, whoever did the work:
            // one that moved the due date, or the first one, which may land on the date already set. The new date must
            // also be ahead: a record so old that the equipment is still due leaves the visit waiting, as do a follow-up
            // and a paper record entered after a later service.
            if ($log->kind === MaintenanceKind::Scheduled
                && ($firstService || $nextDue?->toDateString() !== $dueBefore)
                && $nextDue?->greaterThan(today())) {
                MaintenanceVisitDevices::query()->where('device_id', $device->id)->whereNull('maintenance_log_id')
                    ->update(['maintenance_log_id' => $log->id]);
            }

            return $log->refresh();
        });
    }

    private function start(): MaintenanceLogs
    {
        return DB::transaction(function (): MaintenanceLogs {
            // The lock makes "one unfinished log per device" hold when two people start at once.
            $device = Devices::query()->lockForUpdate()->findOrFail($this->deviceId);
            $open = $device->maintenanceLogs()->open()->with('performer')->first();

            if ($open !== null) {
                if ($open->performed_by === auth()->id()) {
                    return $open;
                }

                throw ValidationException::withMessages(['form.blocked' => __(':name already has maintenance :number open for this equipment.', ['name' => $open->performer->name, 'number' => $open->number])]);
            }

            $blocker = $device->maintenanceBlocker();
            $template = $device->activeChecklist();

            if ($blocker !== null || $template === null) {
                throw ValidationException::withMessages(['form.blocked' => ($blocker ?? MaintenanceBlocker::NoChecklist)->label()]);
            }

            $schedule = app(MaintenanceSchedule::class);
            $kind = $this->kind === '' ? $schedule->defaultKind($device) : MaintenanceKind::tryFrom($this->kind);

            if ($kind === null || ! in_array($kind, $schedule->allowedKinds($device), true)) {
                throw ValidationException::withMessages(['form.kind' => __('That kind of maintenance cannot be started on this equipment now.')]);
            }

            $log = MaintenanceLogs::query()->create([
                'device_id' => $device->id,
                'checklist_template_id' => $template->id,
                'performed_by' => auth()->id(),
                'started_at' => now(),
                'status' => MaintenanceLogStatus::Draft,
                'kind' => $kind,
                'scheduled_on' => $kind === MaintenanceKind::Scheduled ? $device->next_maintenance_due_on : null,
                'follow_up_of_id' => $kind === MaintenanceKind::FollowUp ? $this->followUpTarget($device) : null,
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

    /** The completed log of this device that the follow-up continues. */
    private function followUpTarget(Devices $device): ?int
    {
        $completed = $device->maintenanceLogs()->completed();

        if ($this->follow_up_of_id !== null) {
            return $completed->whereKey($this->follow_up_of_id)->firstOrFail()->id;
        }

        return $completed->latest('performed_at')->latest('id')->first()?->id;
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

    /**
     * Readable names for the rows of the log, whose keys carry ids; with the names from validationAttributes(), which
     * passing any here would otherwise replace.
     *
     * @return array<string, string>
     */
    private function attributeNames(MaintenanceLogs $log): array
    {
        $names = $this->validationAttributes();

        foreach ($log->items as $item) {
            $names["answers.{$item->id}.response"] = __('answer');
            $names["answers.{$item->id}.remarks"] = __('remarks');
        }

        foreach ($log->fields as $field) {
            $names["fields.{$field->id}"] = $field->label;
        }

        foreach (array_keys($this->actions) as $index) {
            $names["actions.{$index}.action_type"] = __('action');
            $names["actions.{$index}.description"] = __('description');
            $names["actions.{$index}.parts_used"] = __('parts used');
        }

        return $names;
    }

    /** @return array<string, list<string>> */
    private function pendingReasonRules(bool $required): array
    {
        return ['pending_reason' => [$required ? 'required' : 'nullable', 'string', 'max:1000']];
    }

    /** The log being edited, only if the signed-in user owns it and it is unfinished. */
    private function editableLog(bool $lock = false): MaintenanceLogs
    {
        $query = MaintenanceLogs::query()->with(['items.checklistTemplateItem', 'fields', 'checklistTemplate', 'performer']);

        $log = ($lock ? $query->lockForUpdate() : $query)->findOrFail($this->logId);

        abort_unless($log->performed_by === auth()->id(), 403);

        if (! $log->status->isOpen()) {
            throw ValidationException::withMessages(['form.blocked' => $log->status === MaintenanceLogStatus::Cancelled
                ? __('This maintenance was cancelled and can no longer be changed.')
                : __('This log is completed and can no longer be changed.')]);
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
            'condition_after' => [$presence, Rule::enum(DeviceCondition::class), ...($strict ? [$this->notAwaitingRepair()] : [])],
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

    /** Equipment that still needs repair isn't finished; the log waits as pending. */
    private function notAwaitingRepair(): Closure
    {
        return function (string $attribute, mixed $value, Closure $fail): void {
            if ($value === DeviceCondition::NeedsRepair->value) {
                $fail(__('Equipment that still needs repair can\'t be completed. Save it as pending instead.'));
            }
        };
    }

    /** The finish time may not be earlier than the start time. */
    private function notBeforeStart(): Closure
    {
        return function (string $attribute, mixed $value, Closure $fail): void {
            $finished = strtotime((string) $value);
            $started = strtotime((string) $this->started_at);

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
            'performed_at' => blank($this->performed_at) ? null : CarbonImmutable::parse($this->performed_at),
            'started_at' => blank($this->started_at) ? $log->started_at : CarbonImmutable::parse($this->started_at),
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
