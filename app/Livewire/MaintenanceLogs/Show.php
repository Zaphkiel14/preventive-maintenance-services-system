<?php

namespace App\Livewire\MaintenanceLogs;

use App\Enums\MaintenanceLogStatus;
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
 * A maintenance log, read-only, for anyone signed in, whatever its status. Changes are made on the edit page, by the
 * performer; others can take an unfinished one over first.
 */
#[Title('Maintenance log')]
class Show extends Component
{
    use ShowsDeviceHistory;

    #[Locked]
    public int $logId;

    public MaintenanceLogForm $form;

    public function mount(MaintenanceLogs $log): void
    {
        $this->logId = $log->id;
    }

    /** Whether the signed-in user may open the edit page. */
    #[Computed]
    public function canEdit(): bool
    {
        return $this->log()->status->isOpen() && $this->log()->performed_by === auth()->id();
    }

    /** Anyone may take over a pending log; only an admin one still in progress. */
    #[Computed]
    public function canTakeOver(): bool
    {
        return $this->form->canTakeOver($this->log());
    }

    /** Only an administrator may cancel, and only pending work. */
    #[Computed]
    public function canCancel(): bool
    {
        return $this->form->canCancel($this->log());
    }

    /** Call the pending maintenance off with the reason in form.cancelled_reason. */
    public function cancel(): void
    {
        $this->form->cancel($this->logId);
        $this->form->reset('cancelled_reason');
        unset($this->log, $this->groups, $this->canEdit, $this->canTakeOver, $this->canCancel, $this->canFollowUp);

        Flux::modal('cancel-maintenance')->close();
        Flux::toast(variant: 'success', text: __('Maintenance cancelled.'));
    }

    /** A follow-up can be opened from a completed log while nothing is unfinished on the device. */
    #[Computed]
    public function canFollowUp(): bool
    {
        $log = $this->log();

        return $log->status === MaintenanceLogStatus::Completed
            && $log->device->isLoggable()
            && ! $log->device->maintenanceLogs()->open()->exists();
    }

    /** Make the signed-in user the performer and open the edit page. */
    public function takeOver(): void
    {
        $log = $this->form->takeOver($this->logId);

        Flux::toast(variant: 'success', text: __('You have taken over this maintenance.'));
        $this->redirectRoute('maintenance-logs.edit', $log, navigate: true);
    }

    /** With device, performer, checklistTemplate, items (in checklist order) and actions loaded. */
    #[Computed]
    public function log(): MaintenanceLogs
    {
        return MaintenanceLogs::query()->with(['device', 'performer', 'canceller', 'checklistTemplate', 'followUpOf', 'fields', 'items.checklistTemplateItem.section', 'actions'])->findOrFail($this->logId);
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

    public function render(): View
    {
        return view('livewire.maintenance-logs.show');
    }
}
