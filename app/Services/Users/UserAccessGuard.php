<?php

namespace App\Services\Users;

use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;

/**
 * Keeps at least one active administrator and stops administrators locking themselves out.
 *
 * Use it inside a transaction: lock() first, then violations() on the rows it returned. Every change locks the same
 * active administrator rows in id order, so two administrators can't demote or deactivate each other at once.
 */
class UserAccessGuard
{
    /**
     * Lock the active administrators and the accounts in $userIds, in id order.
     *
     * @param  list<int>  $userIds
     * @return Collection<int, User> keyed by id
     */
    public function lock(array $userIds): Collection
    {
        return User::query()
            ->where(fn (Builder $query) => $query->whereIn('id', $userIds)->orWhere(fn (Builder $query) => $query->admins()->active()))
            ->orderBy('id')
            ->lockForUpdate()
            ->get()
            ->keyBy('id');
    }

    /**
     * Why $actor may not leave $target as an administrator or not, active or not; keyed is_admin / deactivated_at.
     * Aborts when $actor is no longer an active administrator.
     *
     * @param  Collection<int, User>  $locked  From lock().
     * @return array<string, string>
     */
    public function violations(Collection $locked, User $actor, User $target, bool $isAdmin, bool $isActive): array
    {
        $current = $locked->get($actor->id);

        abort_unless($current !== null && $current->is_admin && $current->isActive(), 403);

        $errors = [];

        if ($actor->id === $target->id) {
            if (! $isAdmin && $target->is_admin) {
                $errors['is_admin'] = __("You can't remove your own administrator access.");
            }

            if (! $isActive && $target->isActive()) {
                $errors['deactivated_at'] = __("You can't deactivate your own account.");
            }

            if ($errors !== []) {
                return $errors;
            }
        }

        $wasActiveAdmin = $target->is_admin && $target->isActive();

        if ($wasActiveAdmin && ! ($isAdmin && $isActive)
            && $locked->doesntContain(fn (User $user): bool => $user->id !== $target->id && $user->is_admin && $user->isActive() && ! $user->isServiceAccount())) {
            $errors[$isAdmin ? 'deactivated_at' : 'is_admin'] = __('At least one active administrator is required. Make someone else an administrator first.');
        }

        return $errors;
    }
}
