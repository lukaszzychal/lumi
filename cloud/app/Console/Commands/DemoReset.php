<?php

declare(strict_types=1);

namespace App\Console\Commands;

use Illuminate\Console\Attributes\AsCommand;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Redis;
use Illuminate\Support\Facades\Storage;
use Throwable;

/**
 * Nightly reset of the public demo to its golden state (Portfolio360 DEMO-RESET contract):
 * fresh schema and seed, empty Redis (queue, cache, sessions), no export files. Refuses to run outside demo mode.
 */
#[AsCommand(name: 'lumi:demo-reset', description: 'Reset the public demo to its golden state')]
final class DemoReset extends Command
{
    protected $signature = 'lumi:demo-reset';

    public function handle(): int
    {
        if (! config('lumi.demo')) {
            $this->error('LUMI_DEMO is off: this command wipes all data and runs only on a demo installation.');

            return self::FAILURE;
        }

        $started = microtime(true);
        $this->callSilently('down', ['--retry' => 15]);
        try {
            $this->call('migrate:fresh', ['--seed' => true, '--force' => true]);
            foreach (['default', 'cache'] as $connection) {
                Redis::connection($connection)->flushdb();
            }
            Storage::disk('local')->deleteDirectory('exports');
        } catch (Throwable $e) {
            report($e);
            $this->error('Reset failed: '.$e->getMessage());

            return self::FAILURE;
        } finally {
            $this->callSilently('up');
        }

        $this->info(sprintf('Demo reset done in %.1f s.', microtime(true) - $started));

        return self::SUCCESS;
    }
}
