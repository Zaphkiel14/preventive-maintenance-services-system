<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Services\RegistrationOutbox;
use Illuminate\Http\JsonResponse;

/** Lets IMS ask for the waiting registration requests to be sent now. They are queued, not sent in this request. */
class SendRegistrationRequestsController extends Controller
{
    public function __invoke(RegistrationOutbox $outbox): JsonResponse
    {
        return response()->json(['data' => ['queued' => $outbox->dispatchPending()]], 202);
    }
}
