<?php

namespace App\Enums;

/** What an integration's API token may do. */
enum ApiAbility: string
{
    case SendRegistrationRequests = 'registration-requests:send';

    public function label(): string
    {
        return match ($this) {
            self::SendRegistrationRequests => __('Send registration requests'),
        };
    }

    public function color(): string
    {
        return match ($this) {
            self::SendRegistrationRequests => 'blue',
        };
    }
}
