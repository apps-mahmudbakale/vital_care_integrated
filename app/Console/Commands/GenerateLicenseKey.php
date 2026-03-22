<?php

namespace App\Console\Commands;

use App\Services\LicenseService;
use Illuminate\Console\Command;

class GenerateLicenseKey extends Command
{
    protected $signature = 'license:generate
                            {--days=365 : Number of days the license is valid}
                            {--until= : Explicit expiry date (YYYY-MM-DD), overrides --days}
                            {--notes= : Optional notes (e.g. client name)}';

    protected $description = 'Generate a signed license key for Nova Venus Core';

    public function handle(): int
    {
        $until = $this->option('until')
            ? \Carbon\Carbon::parse($this->option('until'))->toDateString()
            : now()->addDays((int) $this->option('days'))->toDateString();

        $notes = $this->option('notes') ?? 'Nova Venus Core License';
        $key   = LicenseService::generateKey($until, $notes);

        $this->newLine();
        $this->line('  <fg=cyan>Nova Venus Core — License Key Generator</>');
        $this->line('  ' . str_repeat('─', 52));
        $this->line("  <fg=yellow>Valid Until :</> {$until}");
        $this->line("  <fg=yellow>Notes       :</> {$notes}");
        $this->newLine();
        $this->line('  <fg=green>LICENSE KEY:</> (copy the line below)');
        $this->newLine();
        $this->line("  <fg=white;bg=blue;options=bold>  {$key}  </>");
        $this->newLine();
        $this->line('  Paste this key in the application under License → Activate License.');
        $this->newLine();

        return self::SUCCESS;
    }
}
