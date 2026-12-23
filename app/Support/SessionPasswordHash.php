<?php

namespace App\Support;

use App\Models\User;
use Illuminate\Support\Facades\Auth;

/**
 * AuthenticateSession signs out every session whose stored password hash no longer matches the user's password.
 * Livewire runs that middleware before the component action, so after a user changes their own password in one, this
 * session would still hold the old hash. Refreshing it keeps this session while every other one is still ended.
 */
class SessionPasswordHash
{
    public static function refreshFor(User $user): void
    {
        $guard = Auth::guard('web');

        if (! $user->is($guard->user())) {
            return;
        }

        $guard->getSession()->put('password_hash_web', $guard->hashPasswordForCookie($user->getAuthPassword()));
    }
}
