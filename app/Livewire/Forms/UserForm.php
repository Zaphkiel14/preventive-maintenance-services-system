<?php

namespace App\Livewire\Forms;

use App\Concerns\PasswordValidationRules;
use App\Concerns\ProfileValidationRules;
use App\Models\User;
use App\Services\Users\UserAccessGuard;
use App\Support\SessionPasswordHash;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rules\Password;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Locked;
use Livewire\Form;

/**
 * An administrator creates or edits an account. The administrator flag is set explicitly, never by mass assignment, and
 * every change to it goes through UserAccessGuard.
 */
class UserForm extends Form
{
    use PasswordValidationRules, ProfileValidationRules;

    #[Locked]
    public ?int $userId = null;

    public string $name = '';

    public string $email = '';

    public string $position = '';

    public bool $is_admin = false;

    /** The temporary password. Required for a new account; blank keeps the current one. */
    public string $password = '';

    public string $password_confirmation = '';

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
        $this->name = $user->name;
        $this->email = $user->email;
        $this->position = $user->position ?? '';
        $this->is_admin = $user->is_admin;
    }

    /**
     * @return array<string, mixed>
     */
    protected function rules(): array
    {
        return [
            ...$this->profileRules($this->userId),
            'is_admin' => ['boolean'],
            'password' => $this->userId === null
                ? $this->passwordRules()
                : ['nullable', 'string', Password::default(), 'confirmed'],
        ];
    }

    /**
     * @throws ValidationException when the change would demote the acting or the last active administrator
     */
    public function store(): User
    {
        // Fortify lowercases the email at sign in, so it is stored that way.
        if (config('fortify.lowercase_usernames')) {
            $this->email = Str::lower($this->email);
        }

        $this->validate();

        /** @var User $actor */
        $actor = Auth::user();

        $user = DB::transaction(function () use ($actor): User {
            $guard = app(UserAccessGuard::class);
            $locked = $guard->lock(array_values(array_filter([$actor->id, $this->userId])));

            if ($this->userId === null) {
                $current = $locked->get($actor->id);
                abort_unless($current !== null && $current->is_admin && $current->isActive(), 403);

                $user = new User;
                $user->forceFill(['email_verified_at' => now()]);
            } else {
                $user = $locked->get($this->userId) ?? abort(404);
                abort_if($user->isServiceAccount(), 404);

                $violations = $guard->violations($locked, $actor, $user, $this->is_admin, $user->isActive());

                if ($violations !== []) {
                    throw ValidationException::withMessages(collect($violations)
                        ->mapWithKeys(fn (string $message, string $field): array => ["form.{$field}" => $message])
                        ->all());
                }
            }

            $user->fill([
                'name' => $this->name,
                'email' => $this->email,
                'position' => filled($this->position) ? trim($this->position) : null,
            ]);

            if ($this->password !== '') {
                $user->password = $this->password;
            }

            $user->is_admin = $this->is_admin;
            $user->save();

            return $user;
        }, attempts: 3);

        // Changing your own password keeps this session; every other session of that account ends.
        if ($user->wasChanged('password')) {
            SessionPasswordHash::refreshFor($user);
        }

        $this->reset('password', 'password_confirmation');

        return $user;
    }
}
