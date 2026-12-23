<?php

namespace App\Livewire\Users;

use App\Livewire\Forms\UserDeactivationForm;
use App\Models\MaintenanceLogs;
use App\Models\MaintenanceVisits;
use App\Models\User;
use Flux\Flux;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Gate;
use Livewire\Attributes\Computed;
use Livewire\Attributes\On;
use Livewire\Component;

/**
 * Deactivate modal (name: user-deactivate). Open it with the Livewire event `deactivate-user` (the account's id).
 * Dispatches `user-saved`.
 *
 * @property-read User|null $user
 */
class Deactivate extends Component
{
    public UserDeactivationForm $form;

    #[On('deactivate-user')]
    public function open(int $id): void
    {
        Gate::authorize('manage-users');
        abort_if($id === Auth::id(), 403);

        $this->form->load(User::query()->people()->active()->findOrFail($id));
        unset($this->user, $this->visits, $this->logs, $this->candidates);

        Flux::modal('user-deactivate')->show();
    }

    #[Computed]
    public function user(): ?User
    {
        return $this->form->userId === null ? null : User::query()->people()->find($this->form->userId);
    }

    /**
     * Their planned and missed visits, soonest first. Loaded: visitDevices.device.
     *
     * @return Collection<int, MaintenanceVisits>
     */
    #[Computed]
    public function visits(): Collection
    {
        if ($this->form->userId === null || ! Gate::allows('manage-users')) {
            return new Collection;
        }

        return MaintenanceVisits::query()->open()->where('assigned_to', $this->form->userId)
            ->with('visitDevices.device')->orderBy('visit_on')->orderBy('id')->get();
    }

    /**
     * Their unfinished maintenance, newest first. Loaded: device.
     *
     * @return Collection<int, MaintenanceLogs>
     */
    #[Computed]
    public function logs(): Collection
    {
        if ($this->form->userId === null || ! Gate::allows('manage-users')) {
            return new Collection;
        }

        return MaintenanceLogs::query()->open()->where('performed_by', $this->form->userId)->with('device')->latest('id')->get();
    }

    /**
     * Who can take over the visits.
     *
     * @return array<int, string> names keyed by user id
     */
    #[Computed]
    public function candidates(): array
    {
        if (! Gate::allows('manage-users')) {
            return [];
        }

        return User::query()->people()->active()->whereKeyNot($this->form->userId)->orderBy('name')->pluck('name', 'id')->all();
    }

    public function deactivate(): void
    {
        Gate::authorize('manage-users');
        $user = $this->form->store();

        Flux::modal('user-deactivate')->close();
        Flux::toast(variant: 'success', text: __(':name deactivated.', ['name' => $user->name]));
        $this->dispatch('user-saved', id: $user->id);
    }

    public function render(): View
    {
        return view('livewire.users.deactivate');
    }
}
