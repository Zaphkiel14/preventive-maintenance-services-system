<?php

namespace App\Livewire\Forms;

use App\Models\Devices;
use App\Models\MaintenanceVisitDevices;
use App\Models\MaintenanceVisits;
use App\Models\User;
use App\Notifications\VisitAssigned;
use App\Services\Users\UserAccessGuard;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Locked;
use Livewire\Form;

/**
 * Deactivates an account and hands its open visits to someone else. Unfinished maintenance stays: an administrator or
 * a colleague can take it over.
 */
class UserDeactivationForm extends Form
{
    #[Locked]
    public ?int $userId = null;

    /** Who gets the open visits; required when there are any. */
    public string $hand_over_to = '';

    public function initialize(): void
    {
        $this->reset();
        $this->resetValidation();
    }

    public function load(User $user): void
    {
        abort_if($user->isServiceAccount(), 404);

        $this->initialize();
        $this->userId = $user->id;
    }

    public function store(): User
    {
        /** @var User $actor */
        $actor = Auth::user();
        $userId = $this->userId ?? abort(404);
        // Nothing here calls validate(), which would otherwise clear the last attempt's message.
        $this->resetValidation();
        $handOverTo = ctype_digit($this->hand_over_to) ? (int) $this->hand_over_to : null;

        // Read before the transaction: devices are locked first, as when a visit is saved.
        $deviceIds = MaintenanceVisitDevices::query()
            ->whereNull('maintenance_log_id')
            ->whereIn('maintenance_visit_id', MaintenanceVisits::query()->open()->where('assigned_to', $userId)->select('id'))
            ->pluck('device_id')
            ->all();

        $handedOver = null;

        $deactivated = DB::transaction(function () use ($actor, $userId, $handOverTo, $deviceIds, &$handedOver): User {
            Devices::query()->withTrashed()->whereKey($deviceIds)->orderBy('id')->lockForUpdate()->get(['id']);

            $guard = app(UserAccessGuard::class);
            $locked = $guard->lock(array_values(array_filter([$actor->id, $userId, $handOverTo])));
            $user = $locked->get($userId) ?? abort(404);
            abort_if($user->isServiceAccount(), 404);

            $violations = $guard->violations($locked, $actor, $user, $user->is_admin, false);

            if ($violations !== []) {
                throw ValidationException::withMessages(['form.hand_over_to' => array_values($violations)[0]]);
            }

            $visits = MaintenanceVisits::query()->open()->where('assigned_to', $user->id)->lockForUpdate()->get();

            if ($visits->isNotEmpty()) {
                $receiver = $handOverTo === null ? null : $locked->get($handOverTo);

                if ($receiver === null || $receiver->id === $user->id || ! $receiver->isActive() || $receiver->isServiceAccount()) {
                    throw ValidationException::withMessages(['form.hand_over_to' => __('Choose an active person to take over the open visits.')]);
                }

                MaintenanceVisits::query()->whereKey($visits->modelKeys())->update(['assigned_to' => $receiver->id]);
                $handedOver = [$receiver, $visits];
            }

            if ($user->isActive()) {
                $user->forceFill(['deactivated_at' => now()]);
                $user->save();
            }

            return $user;
        }, attempts: 3);

        if ($handedOver !== null) {
            VisitAssigned::tell($handedOver[0], $actor, $handedOver[1]);
        }

        return $deactivated;
    }
}
