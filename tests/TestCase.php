<?php

namespace Tests;

use Illuminate\Filesystem\Filesystem;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Testing\TestCase as BaseTestCase;
use Illuminate\Support\Facades\ParallelTesting;
use Laravel\Fortify\Features;
use RuntimeException;

abstract class TestCase extends BaseTestCase
{
    /**
     * Refuses to run against anything but the in-memory database. A cached config (config:cache, optimize) overrides
     * phpunit.xml, and RefreshDatabase would then wipe the development database.
     */
    public function createApplication(): Application
    {
        $app = parent::createApplication();

        $connection = $app['config']->get('database.default');
        $database = $app['config']->get("database.connections.{$connection}.database");

        if ($database !== ':memory:') {
            throw new RuntimeException("Tests must use the in-memory database, not [{$database}]. Run `php artisan config:clear` and try again.");
        }

        return $app;
    }

    /**
     * Storage::fake() empties its folder, so two test runs at the same time would delete each other's files. The
     * process id gives each run its own folders, removed again when the run ends.
     */
    protected function setUp(): void
    {
        parent::setUp();

        if (isset($_SERVER['TEST_TOKEN'])) {
            return;
        }

        $token = 'run'.getmypid();
        ParallelTesting::resolveTokenUsing(fn (): string => $token);

        static $cleanupRegistered = false;

        if (! $cleanupRegistered) {
            $cleanupRegistered = true;
            $folders = storage_path("framework/testing/disks/*_test_{$token}");

            register_shutdown_function(function () use ($folders): void {
                foreach (glob($folders, GLOB_ONLYDIR) ?: [] as $folder) {
                    (new Filesystem)->deleteDirectory($folder);
                }
            });
        }
    }

    protected function skipUnlessFortifyHas(string $feature, ?string $message = null): void
    {
        if (! Features::enabled($feature)) {
            $this->markTestSkipped($message ?? "Fortify feature [{$feature}] is not enabled.");
        }
    }
}
