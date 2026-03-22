<?php

namespace App\Console\Commands;

use App\Services\LicenseService;
use Illuminate\Console\Command;

class SetFeatureAccessKey extends Command
{
    protected $signature = 'license:set-access-key
                            {--key= : The access key to set (will prompt if not provided)}';

    protected $description = 'Set the Feature Toggle access key (stored as bcrypt hash)';

    public function handle(): int
    {
        LicenseService::ensureTables();

        $key = $this->option('key') ?? $this->secret('Enter new Feature Toggle access key (min 8 chars)');

        if (strlen($key) < 8) {
            $this->error('Access key must be at least 8 characters.');
            return self::FAILURE;
        }

        LicenseService::setAccessKey($key);

        $this->newLine();
        $this->line('  <fg=cyan>Nova Venus Core — Feature Toggle Access Key</>');
        $this->line('  ' . str_repeat('─', 48));
        $this->line('  <fg=green>Access key set successfully.</>');
        $this->line('  Use this key in the application to unlock Feature Toggles.');
        $this->newLine();

        return self::SUCCESS;
    }
}
