<?php

namespace App\Livewire\MaintenanceLogs;

use App\Enums\MaintenanceLogStatus;
use App\Models\MaintenanceLogs;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Locked;
use Livewire\Attributes\Title;
use Livewire\Component;

/**
 * A maintenance log, read-only. Anyone signed in can view a completed log; a draft is private to its performer, who
 * is sent to the edit page.
 */
#[Title('Maintenance log')]
class Show extends Component
{
    #[Locked]
    public int $logId;

    public function mount(MaintenanceLogs $log): void
    {
        if ($log->status === MaintenanceLogStatus::Draft) {
            abort_unless($log->performed_by === auth()->id(), 403);

            $this->redirectRoute('maintenance-logs.edit', $log, navigate: true);
        }

        $this->logId = $log->id;
    }

    /** With device, performer, checklistTemplate, items (in checklist order) and actions loaded. */
    #[Computed]
    public function log(): MaintenanceLogs
    {
        return MaintenanceLogs::query()->with(['device', 'performer', 'checklistTemplate', 'items.checklistTemplateItem', 'actions'])->findOrFail($this->logId);
    }

    public function render(): View
    {
        return view('livewire.maintenance-logs.show');
    }
}
