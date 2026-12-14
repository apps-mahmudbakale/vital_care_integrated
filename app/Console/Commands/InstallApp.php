<?php

namespace App\Console\Commands;

use App\Models\User;
use App\Services\LicenseService;
use Database\Seeders\DefaultBranchSeeder;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

class InstallApp extends Command
{
    protected $signature = 'app:install
                            {--fresh : Drop all tables and start from scratch (use with care)}
                            {--license-days=365 : Number of days the license is valid for}
                            {--admin-email=admin@admin.com : Admin user email}
                            {--admin-password=secret : Admin user password}
                            {--company-password= : Password to lock/unlock the license panel (auto-generated if omitted)}';

    protected $description = 'Fresh install: migrate, seed permissions, create default branch, seed admin user, write license key and company lock password';

    public function handle(): int
    {
        $this->newLine();
        $this->line('  <fg=cyan;options=bold>EMR Install Wizard</>');
        $this->line('  ' . str_repeat('─', 50));
        $this->newLine();

        // ── 1. Migrations ─────────────────────────────────────────────────
        $this->step('Running database migrations');

        if ($this->option('fresh')) {
            if (!$this->confirm('  ⚠  --fresh will DROP all tables. Continue?', false)) {
                $this->warn('  Aborted.');
                return 1;
            }
            $this->call('migrate:fresh', ['--force' => true]);
        } else {
            $this->call('migrate', ['--force' => true]);
        }

        // Clear cached settings after migration
        $this->call('settings:clear-cache');
        $this->call('settings:clear-discovered');

        $this->ok('Migrations complete');

        // ── 2. Permissions & roles ────────────────────────────────────────
        $this->step('Seeding roles & permissions');
        $this->call('db:seed', ['--class' => RolesAndPermissionsSeeder::class, '--force' => true]);
        $this->ok('Roles and permissions seeded');

        // ── 3. Default branch ─────────────────────────────────────────────
        $this->step('Creating default branch');
        if (DB::table('branches')->exists()) {
            $this->line('  <fg=yellow>Branch already exists — skipping.</>');
        } else {
            $this->call('db:seed', ['--class' => DefaultBranchSeeder::class, '--force' => true]);
            $this->ok('Default branch created');
        }

        // ── 4. Religions ──────────────────────────────────────────────────
        $this->step('Seeding religions');
        foreach (['Islam', 'Christianity', 'Others'] as $religion) {
            \App\Models\Religion::firstOrCreate(['name' => $religion]);
        }
        $this->ok('Religions seeded');

        // ── 5. Default private billing plan ──────────────────────────────
        $this->step('Seeding default billing plan');
        \App\Models\HmoPlan::firstOrCreate(
            ['name' => 'Private'],
            [
                'code'         => 'PRIVATE',
                'is_insurance' => false,
                'is_default'   => true,
            ]
        );
        $this->ok('Default private plan ready');

        // ── 6. Payment methods ────────────────────────────────────────────
        $this->step('Seeding payment methods');
        $paymentMethods = ['Cash', 'POS', 'Bank Transfer', 'Mobile Money', 'Cheque'];
        foreach ($paymentMethods as $method) {
            \App\Models\PaymentMethod::firstOrCreate(['name' => $method]);
        }
        $this->ok('Payment methods seeded');

        // ── 7. Cash points ────────────────────────────────────────────────
        $this->step('Seeding cash points');
        $branch = DB::table('branches')->first();
        $cashPoints = ['Main Till', 'Pharmacy Till', 'Lab Till', 'Radiology Till'];
        foreach ($cashPoints as $point) {
            \App\Models\CashPoint::firstOrCreate(
                ['name' => $point],
                ['branch_id' => $branch?->id, 'is_active' => true]
            );
        }
        $this->ok('Cash points seeded');

        // ── 8. Backfill service items ─────────────────────────────────────
        $this->step('Backfilling service_items catalogue');
        $this->call('db:seed', ['--class' => \Database\Seeders\ServiceItemBackfillSeeder::class, '--force' => true]);
        $this->ok('Service items catalogue synced');

        // ── 9. Admin user ─────────────────────────────────────────────────
        $this->step('Creating admin user');
        $adminEmail    = $this->option('admin-email');
        $adminPassword = $this->option('admin-password');

        $admin = User::firstOrCreate(
            ['email' => $adminEmail],
            [
                'firstname' => 'Admin',
                'lastname'  => 'User',
                'password'  => Hash::make($adminPassword),
            ]
        );
        $admin->assignRole('admin');

        // Add admin to default branch
        if ($branch) {
            DB::table('branch_user')->insertOrIgnore([
                'branch_id' => $branch->id,
                'user_id'   => $admin->id,
            ]);
        }
        $this->ok("Admin user: <fg=white>{$adminEmail}</> / password: <fg=white>{$adminPassword}</>");

        // ── 10. License key ────────────────────────────────────────────────
        $this->step('Writing license key to license.sqlite');
        LicenseService::ensureTables();

        $days      = max(1, (int) $this->option('license-days'));
        $validUntil = now()->addDays($days)->toDateString();
        $licenseKey = LicenseService::generateKey($validUntil, 'Installed via app:install');

        LicenseService::activateLicense($licenseKey, $validUntil, 'Installed via app:install');
        $this->ok("License valid until: <fg=white>{$validUntil}</> ({$days} days)");
        $this->line("  Key: <fg=gray>{$licenseKey}</>");

        // ── 11. Company lock password ─────────────────────────────────────
        $this->step('Setting company lock password');

        $companyPassword = $this->option('company-password')
            ?: $this->generatePassword();

        LicenseService::setAccessKey($companyPassword);
        $this->ok("Company lock password set: <fg=white;options=bold>{$companyPassword}</>");

        // ── Summary ───────────────────────────────────────────────────────
        $this->newLine();
        $this->line('  <fg=green;options=bold>✓  Installation complete!</>');
        $this->newLine();
        $this->table(
            ['Setting', 'Value'],
            [
                ['Admin email',       $adminEmail],
                ['Admin password',    $adminPassword],
                ['License valid until', $validUntil],
                ['License key',       substr($licenseKey, 0, 40) . '…'],
                ['Company password',  $companyPassword],
                ['Default branch',    $branch ? ($branch->name ?? 'Main') : 'Main'],
            ]
        );
        $this->newLine();
        $this->warn('  Save the company password — it cannot be recovered, only reset by re-running app:install.');
        $this->newLine();

        return 0;
    }

    // ── Helpers ───────────────────────────────────────────────────────────

    private function step(string $message): void
    {
        $this->line("  <fg=cyan>→</> {$message}…");
    }

    private function ok(string $message): void
    {
        $this->line("  <fg=green>✓</> {$message}");
    }

    /**
     * Generate a readable random password: two words + four digits.
     * e.g.  Falcon-Eagle-7483
     */
    private function generatePassword(): string
    {
        $words = [
            'Falcon', 'Eagle', 'Tiger', 'Cedar', 'River', 'Stone',
            'Solar', 'Blaze', 'Swift', 'Coral', 'Delta', 'Prime',
            'Argon', 'Nexus', 'Orbit', 'Pulse', 'Raven', 'Sigma',
        ];
        $w1 = $words[array_rand($words)];
        $w2 = $words[array_rand($words)];
        $n  = str_pad((string) random_int(1000, 9999), 4, '0', STR_PAD_LEFT);
        return "{$w1}-{$w2}-{$n}";
    }
}
