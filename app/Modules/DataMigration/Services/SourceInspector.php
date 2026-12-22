<?php

namespace App\Modules\DataMigration\Services;

use Illuminate\Support\Facades\DB;

class SourceInspector
{
    public const CONNECTION = 'fmc_source';

    public function tableExists(string $table): bool
    {
        return DB::connection(self::CONNECTION)
            ->selectOne("SELECT to_regclass('public.{$table}') IS NOT NULL AS exists")->exists;
    }

    public function count(string $table): int
    {
        if (! $this->tableExists($table)) {
            return 0;
        }

        return (int) DB::connection(self::CONNECTION)->table($table)->count();
    }

    /**
     * Stream rows from a source table in chunks using keyset pagination.
     */
    public function chunk(string $table, string $key = 'id', int $size = 500, ?int $afterId = null, ?callable $callback = null): int
    {
        $processed = 0;
        $lastId = $afterId;

        do {
            $query = DB::connection(self::CONNECTION)->table($table)->orderBy($key);
            if ($lastId !== null) {
                $query->where($key, '>', $lastId);
            }
            $rows = $query->limit($size)->get();

            if ($rows->isEmpty()) {
                break;
            }

            foreach ($rows as $row) {
                $lastId = $row->{$key};
                $processed++;
                if ($callback) {
                    $callback($row);
                }
            }
        } while ($rows->count() === $size);

        return $processed;
    }

    public function row(string $table, int $id)
    {
        return DB::connection(self::CONNECTION)->table($table)->where('id', $id)->first();
    }

    public function rows(string $table, array $conditions = [], int $limit = 1000)
    {
        $query = DB::connection(self::CONNECTION)->table($table);
        foreach ($conditions as $column => $value) {
            $query->where($column, $value);
        }

        return $query->limit($limit)->get();
    }

    public function pluck(string $table, string $column, string $key = 'id')
    {
        return DB::connection(self::CONNECTION)->table($table)->pluck($column, $key);
    }

    /** All public table names. */
    public function tables(): array
    {
        return collect(DB::connection(self::CONNECTION)->select(
            "SELECT tablename FROM pg_tables WHERE schemaname = 'public' ORDER BY tablename"
        ))->pluck('tablename')->all();
    }

    /** Column names for a table. */
    public function columns(string $table): array
    {
        return collect(DB::connection(self::CONNECTION)->select(
            "SELECT column_name FROM information_schema.columns WHERE table_schema='public' AND table_name = ? ORDER BY ordinal_position",
            [$table]
        ))->pluck('column_name')->all();
    }
}
