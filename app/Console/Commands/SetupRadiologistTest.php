<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\Artisan;

class SetupRadiologistTest extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'radiologist:setup-test';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Setup test data for radiologist system (4 radiologists + 10 radiology requests)';

    /**
     * Execute the console command.
     */
    public function handle()
    {
        $this->info('Setting up radiologist test data...');
        $this->newLine();

        if (!$this->confirm('This will create 4 radiologist users and 10 sample radiology requests. Continue?', true)) {
            $this->info('Operation cancelled.');
            return 0;
        }

        $this->newLine();
        $this->info('Creating test data...');
        
        Artisan::call('db:seed', [
            '--class' => 'Database\\Seeders\\RadiologistTestSeeder'
        ]);

        $this->info(Artisan::output());

        return 0;
    }
}
