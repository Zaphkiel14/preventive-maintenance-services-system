<?php

namespace App\Livewire\MaintenanceLogs;

use App\Enums\DeviceCondition;
use App\Enums\MaintenanceActionType;
use App\Enums\MaintenanceLogStatus;
use App\Livewire\Forms\MaintenanceLogForm;
use App\Models\MaintenanceLogs;
use Flux\Flux;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Locked;
use Livewire\Attributes\Title;
use Livewire\Component;

/**
 * Fill in a draft: answers, actions taken, condition after and when it was done. Only its performer can open it; a
 * completed log redirects to its read-only page.
 */
#[Title('Maintenance log')]
class Edit extends Component
{
    #[Locked]
    public int $logId;

    public MaintenanceLogForm $form;

    public function mount(MaintenanceLogs $log): void
    {
        abort_unless($log->performed_by === auth()->id(), 403);

        if ($log->status === MaintenanceLogStatus::Completed) {
            $this->redirectRoute('maintenance-logs.show', $log, navigate: true);

            return;
        }

        $this->logId = $log->id;
        $this->form->load($log->load(['items', 'actions']));
    }

    /**
     * The draft, with device, checklist and items in checklist order. Per item use label,
esponse_type,
     * checklistTemplateItem?->is_required and ?->guidance; the answer is bound to
orm.answers.{id}.response and its
     * note to
orm.answers.{id}.remarks. For pass/fail and yes/no items, offer ChecklistAnswer::forType($item->response_type).
     */
    #[Computed]
    public function log(): MaintenanceLogs
    {
        return MaintenanceLogs::query()->with(['device', 'checklistTemplate', 'items.checklistTemplateItem'])->findOrFail($this->logId);
    }

    /** Save the draft as it stands; nothing is required yet. */
    public function save(): void
    {
        $this->form->store();

        unset($this->log);
        Flux::toast(variant: 'success', text: __('Draft saved.'));
    }

    /** Validate everything, complete the log and open it read-only. */
    public function complete(): void
    {
        $log = $this->form->complete();

        Flux::toast(variant: 'success', text: __('Maintenance logged. Next due :date.', ['date' => $log->next_due_on?->format('M d, Y')]));
        $this->redirectRoute('maintenance-logs.show', $log, navigate: true);
    }

    public function addAction(): void
    {
        $this->form->addAction();
    }

    public function removeAction(int $index): void
    {
        $this->form->removeAction($index);
    }

    /** Delete this draft and go back to the device. */
    public function discard(): void
    {
        $log = MaintenanceLogs::query()->draft()->where('performed_by', auth()->id())->findOrFail($this->logId);
        $deviceId = $log->device_id;
        $log->delete();

        Flux::toast(variant: 'success', text: __('Draft discarded.'));
        $this->redirectRoute('devices.show', $deviceId, navigate: true);
    }

    public function render(): View
    {
        return view('livewire.maintenance-logs.edit', [
            'conditions' => DeviceCondition::cases(),
            'actionTypes' => MaintenanceActionType::cases(),
        ]);
    }
}
