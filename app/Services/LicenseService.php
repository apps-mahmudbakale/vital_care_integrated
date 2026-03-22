<?php

namespace App\Services;

use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Cache;

class LicenseService
{
    private const CONNECTION = 'license';
    private const CACHE_TTL  = 300; // 5 minutes
    private const SIGN_SECRET = 'nova-venus-lic-secret-2025'; // change per deployment

    public static function db()
    {
        return DB::connection(self::CONNECTION);
    }

    public static function ensureTables(): void
    {
        $db = self::db();

        $db->statement('CREATE TABLE IF NOT EXISTS license (
            id INTEGER PRIMARY KEY,
            license_key TEXT NOT NULL,
            valid_until TEXT NOT NULL,
            activated_at TEXT NOT NULL,
            notes TEXT
        )');

        $db->statement('CREATE TABLE IF NOT EXISTS feature_unlock (
            id INTEGER PRIMARY KEY,
            access_key_hash TEXT NOT NULL,
            unlocked_at TEXT NOT NULL,
            expires_at TEXT NOT NULL
        )');
    }

    // ─── KEY GENERATION & VERIFICATION ──────────────────────────────────────

    /**
     * Generate a signed license key for a given expiry date.
     * Format: NV-{BASE64(validUntil|notes)}-{HMAC_SIGNATURE}
     */
    public static function generateKey(string $validUntil, ?string $notes = null): string
    {
        $payload = base64_encode($validUntil . '|' . ($notes ?? ''));
        $sig = strtoupper(substr(hash_hmac('sha256', $payload, self::SIGN_SECRET), 0, 16));
        return 'NV-' . $payload . '-' . $sig;
    }

    /**
     * Verify and decode a license key. Returns ['valid_until', 'notes'] or null.
     */
    public static function verifyKey(string $key): ?array
    {
        if (!str_starts_with($key, 'NV-')) return null;

        $parts = explode('-', $key, 3);
        if (count($parts) !== 3) return null;

        [, $payload, $sig] = $parts;
        $expectedSig = strtoupper(substr(hash_hmac('sha256', $payload, self::SIGN_SECRET), 0, 16));

        if (!hash_equals($expectedSig, $sig)) return null;

        $decoded = base64_decode($payload);
        [$validUntil, $notes] = array_pad(explode('|', $decoded, 2), 2, null);

        return ['valid_until' => $validUntil, 'notes' => $notes ?: null];
    }

    // ─── LICENSE ────────────────────────────────────────────────────────────

    public static function getLicense(): ?object
    {
        return Cache::remember('license_record', self::CACHE_TTL, function () {
            return self::db()->table('license')->first();
        });
    }

    public static function isLicenseValid(): bool
    {
        $license = self::getLicense();
        if (!$license) return false;
        return now()->lte(Carbon::parse($license->valid_until));
    }

    public static function daysRemaining(): int
    {
        $license = self::getLicense();
        if (!$license) return 0;
        return max(0, (int) now()->diffInDays(Carbon::parse($license->valid_until), false));
    }

    /**
     * Activate using a generated key — verifies signature before storing.
     */
    public static function activateWithKey(string $key): bool
    {
        $decoded = self::verifyKey($key);
        if (!$decoded) return false;

        self::db()->table('license')->delete();
        self::db()->table('license')->insert([
            'license_key'  => $key,
            'valid_until'  => $decoded['valid_until'],
            'activated_at' => now()->toDateTimeString(),
            'notes'        => $decoded['notes'],
        ]);
        Cache::forget('license_record');
        return true;
    }

    public static function activateLicense(string $key, string $validUntil, ?string $notes = null): void
    {
        self::db()->table('license')->delete();
        self::db()->table('license')->insert([
            'license_key'  => $key,
            'valid_until'  => $validUntil,
            'activated_at' => now()->toDateTimeString(),
            'notes'        => $notes,
        ]);
        Cache::forget('license_record');
    }

    // ─── FEATURE UNLOCK ─────────────────────────────────────────────────────

    public static function isFeatureUnlocked(): bool
    {
        $until = session('feature_unlocked_until');
        if (!$until) return false;
        return now()->lte(Carbon::parse($until));
    }

    public static function unlockFeatures(string $accessKey): bool
    {
        $stored = self::db()->table('feature_unlock')->latest('id')->first();
        if (!$stored) return false;

        if (!password_verify($accessKey, $stored->access_key_hash)) return false;

        session(['feature_unlocked_until' => now()->addHours(2)->toDateTimeString()]);
        return true;
    }

    public static function setAccessKey(string $accessKey): void
    {
        self::db()->table('feature_unlock')->delete();
        self::db()->table('feature_unlock')->insert([
            'access_key_hash' => password_hash($accessKey, PASSWORD_BCRYPT),
            'unlocked_at'     => now()->toDateTimeString(),
            'expires_at'      => now()->subSecond()->toDateTimeString(),
        ]);
        // Clear any active session unlock
        session()->forget('feature_unlocked_until');
    }

    public static function lockFeatures(): void
    {
        session()->forget('feature_unlocked_until');
    }

    // ─── LICENSE PANEL UNLOCK (separate session-based lock) ─────────────────

    /**
     * Verify the access key and unlock the license panel for this session.
     * Reuses the same stored access_key_hash as feature toggles.
     */
    public static function unlockLicensePanel(string $accessKey): bool
    {
        $stored = self::db()->table('feature_unlock')->latest('id')->first();
        if (!$stored) return false;

        if (!password_verify($accessKey, $stored->access_key_hash)) return false;

        session(['license_panel_unlocked_until' => now()->addHours(2)->toDateTimeString()]);
        return true;
    }

    public static function isLicensePanelUnlocked(): bool
    {
        $until = session('license_panel_unlocked_until');
        if (!$until) return false;
        return now()->lte(\Carbon\Carbon::parse($until));
    }
}
