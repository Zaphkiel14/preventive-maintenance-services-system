<?php

namespace App\Console\Commands;

use App\Services\ImsDeviceSync;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\RequestException;
use RuntimeException;

#[Signature('pmss:sync-ims {--full : Ignore the saved cursor, pull every unit and retire the ones IMS no longer lists}')]
#[Description('Sync ICT equipment and catalogue items from the IMS')]
class SyncImsCommand extends Command
{
    public function handle(ImsDeviceSync $sync): int
    {
        try {
            $result = $sync->run((bool) $this->option('full'));
        } catch (ConnectionException|RequestException|RuntimeException $exception) {
            $this->error('IMS sync failed: '.$exception->getMessage());

            return self::FAILURE;
        }

        $this->info("Synced IMS: {$result['created']} created, {$result['updated']} updated, {$result['linked']} linked, {$result['retired']} no longer listed, {$result['mappings']} mappings refreshed.");

        return self::SUCCESS;
    }
}
