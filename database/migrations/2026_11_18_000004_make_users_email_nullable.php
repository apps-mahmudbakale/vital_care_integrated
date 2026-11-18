<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            // Patients are registered without an email address; only staff/user
            // accounts require one (enforced in their own form requests/controllers).
            $table->string('email')->nullable()->change();
        });
    }

    public function down(): void
    {
        // Backfill patient accounts that have no email so NOT NULL can be restored.
        \Illuminate\Support\Facades\DB::table('users')
            ->whereNull('email')
            ->orderBy('id')
            ->each(function (\stdClass $user) {
                \Illuminate\Support\Facades\DB::table('users')
                    ->where('id', $user->id)
                    ->update(['email' => 'user_' . $user->id . '@placeholder.local']);
            });

        Schema::table('users', function (Blueprint $table) {
            $table->string('email')->nullable(false)->change();
        });
    }
};
