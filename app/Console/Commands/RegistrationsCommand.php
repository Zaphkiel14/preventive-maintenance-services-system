<?php

namespace App\Console\Commands;

use App\Services\RegistrationOutbox;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

#[Signature('pmss:registrations')]
#[Description('Send pending registration requests to IMS and follow the ones already sent')]
class RegistrationsCommand extends Command
{
    public function handle(RegistrationOutbox $outbox): int
    {
        $queued = $outbox->dispatchPending();
        $polled = $outbox->pollSubmitted();

        $this->info("Registrations: {$queued} queued, {$polled['linked']} linked, {$polled['rejected']} rejected, {$polled['pending']} still waiting, {$polled['errors']} errors.");

        return self::SUCCESS;
    }
}
