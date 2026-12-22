<?php

namespace App\Modules\DataMigration\Services;

use Carbon\Carbon;

/**
 * Normalizes PostgreSQL timestamps (returned as "YYYY-MM-DD HH:MM:SS+TZ")
 * into MySQL-safe "YYYY-MM-DD HH:MM:SS" strings.
 */
class SourceTime
{
    public static function dt($value): ?string
    {
        if ($value === null || $value === '') {
            return null;
        }
        if ($value instanceof \DateTimeInterface) {
            return Carbon::instance($value)->format('Y-m-d H:i:s');
        }

        return Carbon::parse((string) $value)->format('Y-m-d H:i:s');
    }

    public static function d($value): ?string
    {
        if ($value === null || $value === '') {
            return null;
        }

        return Carbon::parse((string) $value)->format('Y-m-d');
    }
}
