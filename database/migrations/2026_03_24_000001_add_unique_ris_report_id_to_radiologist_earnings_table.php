<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // One earning per RIS report keeps settlement from double-paying a study.
        // Drop any duplicates an older code path left behind, keeping the newest.
        // Resolved with a separate SELECT so this works on MySQL too, which
        // refuses to DELETE from a table it is also selecting from.
        $keepers = DB::table('radiologist_earnings')
            ->whereNotNull('ris_report_id')
            ->select('ris_report_id', DB::raw('MAX(id) as keep_id'))
            ->groupBy('ris_report_id')
            ->pluck('keep_id');

        $obsolete = DB::table('radiologist_earnings')
            ->whereNotNull('ris_report_id')
            ->whereNotIn('id', $keepers)
            ->pluck('id');

        if ($obsolete->isNotEmpty()) {
            DB::table('radiologist_earnings')->whereIn('id', $obsolete)->delete();
        }

        Schema::table('radiologist_earnings', function (Blueprint $table) {
            $table->unique('ris_report_id', 'radiologist_earnings_ris_report_id_unique');
        });
    }

    public function down(): void
    {
        Schema::table('radiologist_earnings', function (Blueprint $table) {
            $table->dropUnique('radiologist_earnings_ris_report_id_unique');
        });
    }
};
