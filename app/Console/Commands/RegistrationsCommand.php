<?php

namespace App\Console\Commands;

use App\Services\RegistrationOutbox;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

#[Signature('pmss:registrations
    {--send : Only queue the pending requests}
    {--poll : Only check the requests already sent}')]
#[Description('Send pending registration requests to IMS and follow the ones already sent')]
class RegistrationsCommand extends Command
{
    public function handle(RegistrationOutbox $outbox): int
    {
        // Neither option means both.
        $send = $this->option('send') || ! $this->option('poll');
        $poll = $this->option('poll') || ! $this->option('send');
        $parts = [];

        if ($send) {
            $parts[] = "{$outbox->dispatchPending()} queued";
        }

        if ($poll) {
            $polled = $outbox->pollSubmitted();
            $parts[] = "{$polled['linked']} linked, {$polled['rejected']} rejected, {$polled['pending']} still waiting, {$polled['errors']} errors";
        }

        $this->info('Registrations: '.implode(', ', $parts).'.');

        return self::SUCCESS;
    }
}
