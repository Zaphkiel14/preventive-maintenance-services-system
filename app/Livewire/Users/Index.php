<?php

namespace App\Livewire\Users;

use App\Enums\UserRole;
use App\Enums\UserStatus;
use App\Livewire\Concerns\PaginatesTables;
use App\Livewire\Concerns\SortsTable;
use App\Models\MaintenanceLogs;
use App\Models\MaintenanceVisits;
use App\Models\User;
use App\Services\Users\UserAccessGuard;
use Flux\Flux;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Livewire\Attributes\Computed;
use Livewire\Attributes\On;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Component;

/**
 * The accounts people sign in with. Service accounts are never listed. Administrators only.
 */
#[Title('Users')]
class Index extends Component
{
    use PaginatesTables;
    use SortsTable;

    #[Url(as: 'q')]
    public string $search = '';

    /** A UserRole value, or '' for all. */
    #[Url]
    public string $role = '';

    /** A UserStatus value, or '' for all. */
    #[Url]
    public string $status = '';

    /** A sortOptions() key, or '' for the default order (name). */
    public string $sortBy = '';

    public string $sortDirection = 'asc';

    public function updated(string $property): void
    {
        if (in_array($property, ['search', 'role', 'status'], true)) {
            $this->resetPage();
        }
    }

    public function clearFilters(): void
    {
        $this->reset('search', 'role', 'status');
        $this->resetPage();
    }

    /**
     * One page of accounts, each with open_visits_count and unfinished_logs_count.
     *
     * @return LengthAwarePaginator<int, User>
     */
    #[Computed]
    public function users(): LengthAwarePaginator
    {
        $search = trim($this->search);
        $like = '%'.addcslashes($search, '%_\\').'%';
        $role = UserRole::tryFrom($this->role);
        $status = UserStatus::tryFrom($this->status);

        $query = User::query()
            ->people()
            ->withCount([
                'assignedVisits as open_visits_count' => fn (Builder $visit) => $visit->whereIn('id', MaintenanceVisits::query()->open()->select('id')),
                'performedLogs as unfinished_logs_count' => fn (Builder $log) => $log->whereIn('id', MaintenanceLogs::query()->open()->select('id')),
            ])
            ->when($search !== '', fn (Builder $query) => $query->where(fn (Builder $query) => $query
                ->where('name', 'like', $like)
                ->orWhere('email', 'like', $like)
                ->orWhere('position', 'like', $like)))
            ->when($role !== null, fn (Builder $query) => $query->where('is_admin', $role === UserRole::Admin))
            ->when($status === UserStatus::Active, fn (Builder $query) => $query->whereNull('deactivated_at'))
            ->when($status === UserStatus::Deactivated, fn (Builder $query) => $query->whereNotNull('deactivated_at'));

        $direction = $this->sortDirection();

        match ($this->sortColumn()) {
            'email' => $query->orderBy('email', $direction),
            'position' => $query->orderByRaw('case when position is null then 1 else 0 end')->orderBy('position', $direction),
            // Administrators first when ascending.
            'role' => $query->orderBy('is_admin', $direction === 'asc' ? 'desc' : 'asc'),
            'status' => $query->orderByRaw('case when deactivated_at is null then 0 else 1 end '.$direction),
            'open_visits' => $query->orderBy('open_visits_count', $direction),
            'unfinished' => $query->orderBy('unfinished_logs_count', $direction),
            default => $query->orderBy('name', $direction),
        };

        return $this->pageOf($query->orderBy('name')->orderBy('id'));
    }

    /** @return array<string, string> */
    public function sortOptions(): array
    {
        return [
            'name' => __('Name'),
            'email' => __('Email'),
            'position' => __('Position'),
            'role' => __('Role'),
            'status' => __('Status'),
            'open_visits' => __('Open visits'),
            'unfinished' => __('Unfinished maintenance'),
        ];
    }

    #[On('user-saved')]
    public function refreshList(): void
    {
        unset($this->users);
    }

    /** Lets a deactivated person sign in again; nothing handed over comes back. */
    public function reactivate(int $id): void
    {
        Gate::authorize('manage-users');

        $user = DB::transaction(function () use ($id): User {
            $actor = (int) Auth::id();
            $locked = app(UserAccessGuard::class)->lock([$actor, $id]);
            $current = $locked->get($actor);
            abort_unless($current !== null && $current->is_admin && $current->isActive(), 403);

            $user = $locked->get($id) ?? abort(404);
            abort_if($user->isServiceAccount(), 404);

            $user->deactivated_at = null;
            $user->save();

            return $user;
        }, attempts: 3);

        unset($this->users);
        Flux::toast(variant: 'success', text: __(':name can sign in again.', ['name' => $user->name]));
    }

    public function render(): View
    {
        return view('livewire.users.index', ['roles' => UserRole::cases(), 'statuses' => UserStatus::cases()]);
    }
}
