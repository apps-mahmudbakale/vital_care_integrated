<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class DefaultBranchSeeder extends Seeder
{
    public function run(): void
    {
        // Insert default Main branch if it doesn't exist
        $branchId = DB::table('branches')->insertGetId([
            'name'                   => 'Main',
            'code'                   => 'MAIN',
            'address'                => null,
            'phone'                  => null,
            'email'                  => null,
            'is_active'              => true,
            'hospital_number_prefix' => null,
            'created_at'             => now(),
            'updated_at'             => now(),
        ]);

        // Create default branch settings with RIS enabled
        DB::table('branch_settings')->insert([
            'branch_id'        => $branchId,
            'ris_mode_enabled' => true,
            'show_radiology'   => true,
            'show_billing'     => true,
            'created_at'       => now(),
            'updated_at'       => now(),
        ]);

        // Backfill all branch-aware tables
        $tables = [
            'patients',
            'radiology_requests',
            'billings',
        ];

        foreach ($tables as $table) {
            DB::table($table)
                ->whereNull('branch_id')
                ->update(['branch_id' => $branchId]);
        }

        // Assign all existing users to the Main branch
        $userIds = DB::table('users')->pluck('id');
        foreach ($userIds as $userId) {
            DB::table('branch_user')->insertOrIgnore([
                'branch_id' => $branchId,
                'user_id'   => $userId,
            ]);
        }
    }
}
