<?php

use App\Enums\ApiAbility;
use App\Http\Controllers\Api\V1\SendRegistrationRequestsController;
use App\Http\Middleware\LimitFailedApiAuthentication;
use Illuminate\Support\Facades\Route;

// Token only: the sanctum guard list is empty, so a signed-in browser session does not get in.
Route::prefix('v1')->name('api.v1.')
    ->middleware([LimitFailedApiAuthentication::class, 'auth:sanctum'])
    ->group(function (): void {
        Route::post('registration-requests/send', SendRegistrationRequestsController::class)
            ->middleware(['abilities:'.ApiAbility::SendRegistrationRequests->value, 'throttle:registration-send'])
            ->name('registration-requests.send');
    });
