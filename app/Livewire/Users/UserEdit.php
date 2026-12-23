<?php

namespace App\Livewire\Users;

use App\Livewire\Forms\UserForm;
use App\Models\User;
use Flux\Flux;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Gate;
use Livewire\Attributes\On;
use Livewire\Component;

/**
 * Create/edit modal (name: user-edit). Open it with the Livewire event `edit-user` (an id to edit, nothing to create).
 * Dispatches `user-saved`.
 */
class UserEdit extends Component
{
    public UserForm $form;

    public function mount(): void
    {
        $this->form->initialize();
    }

    #[On('edit-user')]
    public function open(?int $id = null): void
    {
        Gate::authorize('manage-users');

        if ($id === null) {
            $this->form->initialize();
        } else {
            $this->form->load(User::query()->people()->findOrFail($id));
        }

        Flux::modal('user-edit')->show();
    }

    public function save(): void
    {
        Gate::authorize('manage-users');
        $user = $this->form->store();

        Flux::modal('user-edit')->close();
        Flux::toast(variant: 'success', text: __(':name saved.', ['name' => $user->name]));
        $this->dispatch('user-saved', id: $user->id);
    }

    public function render(): View
    {
        return view('livewire.users.user-edit');
    }
}
