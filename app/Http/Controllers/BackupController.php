<?php

namespace App\Http\Controllers;

use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Carbon\Carbon;

class BackupController extends Controller
{
    /**
     * Stream a SQL dump of the main MySQL database as a downloadable file.
     * Accessible even when the license is expired.
     */
    public function download(): Response
    {
        $dbName   = config('database.connections.mysql.database');
        $filename = 'backup_' . $dbName . '_' . Carbon::now()->format('Ymd_His') . '.sql';

        $tables = DB::select('SHOW TABLES');
        $tableKey = 'Tables_in_' . $dbName;

        $sql = "-- Nova Venus Core — Database Backup\n";
        $sql .= "-- Generated: " . now()->toDateTimeString() . "\n";
        $sql .= "-- Database: {$dbName}\n\n";
        $sql .= "SET FOREIGN_KEY_CHECKS=0;\n\n";

        foreach ($tables as $tableObj) {
            $table = $tableObj->$tableKey;

            // CREATE TABLE statement
            $create = DB::select("SHOW CREATE TABLE `{$table}`");
            $createSql = $create[0]->{'Create Table'};
            $sql .= "DROP TABLE IF EXISTS `{$table}`;\n";
            $sql .= $createSql . ";\n\n";

            // INSERT rows
            $rows = DB::table($table)->get();
            if ($rows->isEmpty()) continue;

            $columns = array_map(fn($col) => "`{$col}`", array_keys((array) $rows->first()));
            $colList = implode(', ', $columns);

            foreach ($rows->chunk(500) as $chunk) {
                $values = $chunk->map(function ($row) {
                    $escaped = array_map(function ($val) {
                        if ($val === null) return 'NULL';
                        return "'" . addslashes((string) $val) . "'";
                    }, (array) $row);
                    return '(' . implode(', ', $escaped) . ')';
                })->implode(",\n  ");

                $sql .= "INSERT INTO `{$table}` ({$colList}) VALUES\n  {$values};\n\n";
            }
        }

        $sql .= "SET FOREIGN_KEY_CHECKS=1;\n";

        return response($sql, 200, [
            'Content-Type'        => 'application/sql',
            'Content-Disposition' => "attachment; filename=\"{$filename}\"",
        ]);
    }
}
