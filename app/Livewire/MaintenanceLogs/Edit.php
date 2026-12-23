<?php

namespace App\Livewire\MaintenanceLogs;

use App\Enums\DeviceCondition;
use App\Enums\MaintenanceActionType;
use App\Enums\PendingReasonPreset;
use App\Livewire\Concerns\ShowsDeviceHistory;
use App\Livewire\Forms\MaintenanceLogForm;
use App\Models\ChecklistTemplateSections;
use App\Models\MaintenanceLogItems;
use App\Models\MaintenanceLogs;
use Flux\Flux;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Collection;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Locked;
use Livewire\Attributes\Title;
use Livewire\Component;

/**
 * Fill in an unfinished log (in progress or pending): answers, actions taken, condition after and when it was done.
 * Only its performer can open it; a completed or cancelled log redirects to its read-only page.
 */
#[Title('Maintenance log')]
class Edit extends Component
{
    use ShowsDeviceHistory;

    #[Locked]
    public int $logId;

    public MaintenanceLogForm $form;

    public function mount(MaintenanceLogs $log): void
    {
        abort_unless($log->performed_by === auth()->id(), 403);

        if (! $log->status->isOpen()) {
            $this->redirectRoute('maintenance-logs.show', $log, navigate: true);

            return;
        }

        $this->logId = $log->id;
        $this->form->load($log->load(['items', 'fields', 'actions']));
    }

    /**
     * The draft, with device, checklist, header fields and items in checklist order. Per item use label,
     * response_type, checklistTemplateItem?->is_required, ?->is_sub_item and ?->guidance; the answer is bound to
     * form.answers.{id}.response and its remarks to form.answers.{id}.remarks. For items whose response_type
     * hasChoices(), offer ChecklistAnswer::forType($item->response_type).
     */
    #[Computed]
    public function log(): MaintenanceLogs
    {
        return MaintenanceLogs::query()->with(['device', 'checklistTemplate', 'followUpOf', 'fields', 'items.checklistTemplateItem.section'])->findOrFail($this->logId);
    }

    /**
     * The items grouped by section, see MaintenanceLogs::itemGroups().
     *
     * @return Collection<int, array{section: ChecklistTemplateSections|null, items: Collection<int, MaintenanceLogItems>}>
     */
    #[Computed]
    public function groups(): Collection
    {
        return $this->log()->itemGroups();
    }

    /** Save the log as it stands; nothing is required yet (a pending one keeps its reason). */
    public function save(): void
    {
        $this->form->store();

        unset($this->log);
        Flux::toast(variant: 'success', text: __('Saved.'));
    }

    /** Set the log aside with the reason in form.pending_reason, and go back to the device. */
    public function markPending(): void
    {
        $log = $this->form->markPending();

        Flux::toast(variant: 'success', text: __('Saved as pending.'));
        $this->redirectRoute('devices.show', $log->device_id, navigate: true);
    }

    /** Validate everything, complete the log and open it read-only. */
    public function complete(): void
    {
        $log = $this->form->complete();

        Flux::toast(variant: 'success', text: $log->next_due_on === null
            ? __('Maintenance logged.')
            : __('Maintenance logged. Next due :date.', ['date' => $log->next_due_on->format('M d, Y')]));
        $this->redirectRoute('maintenance-logs.show', $log, navigate: true);
    }

    /**
     * "Fill the rest": answer the unanswered choice items of the page on screen as in good order. Nothing is saved.
     *
     * @param  array<mixed>  $itemIds
     */
    public function fillRest(array $itemIds): void
    {
        $filled = $this->form->answerUnanswered(array_values(array_map(intval(...), array_filter($itemIds, is_numeric(...)))));

        Flux::toast(text: $filled === 0
            ? __('Nothing on this page was left to fill.')
            : trans_choice('{1} :count item filled. Save to keep it.|[2,*] :count items filled. Save to keep them.', $filled));
    }

    public function addAction(): void
    {
        $this->form->addAction();
    }

    public function removeAction(int $index): void
    {
        $this->form->removeAction($index);
    }

    /** Delete this unfinished (not pending) maintenance and go back to the device. */
    public function discard(): void
    {
        $log = MaintenanceLogs::query()->draft()->where('performed_by', auth()->id())->findOrFail($this->logId);
        $deviceId = $log->device_id;
        $log->delete();

        Flux::toast(variant: 'success', text: __('Maintenance discarded.'));
        $this->redirectRoute('devices.show', $deviceId, navigate: true);
    }

    public function render(): View
    {
        return view('livewire.maintenance-logs.edit', [
            'conditions' => DeviceCondition::cases(),
            'actionTypes' => MaintenanceActionType::cases(),
            'pendingReasons' => PendingReasonPreset::cases(),
        ]);
    }
}
