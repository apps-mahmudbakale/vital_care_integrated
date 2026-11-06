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

        // Backfill all branch-aware tables
        $tables = [
            'patients',
            'admissions',
            'check_ins',
            'appointments',
            'lab_requests',
            'radiology_requests',
            'drug_requests',
            'consumable_requests',
            'dialysis_sessions',
            'procedure_orders',
            'antenatal_enrollments',
            'billings',
        ];

        foreach ($tables as $table) {
            DB::table($table)
                ->whereNull('branch_id')
                ->update(['branch_id' => $branchId]);
        }

        // Assign all existing non-patient users to the Main branch
        $userIds = \DB::table('users')
            ->whereNotIn('id', function ($q) {
                $q->select('model_id')
                  ->from('model_has_roles')
                  ->join('roles', 'model_has_roles.role_id', '=', 'roles.id')
                  ->where('roles.name', 'patient')
                  ->where('model_has_roles.model_type', 'App\\Models\\User');
            })
            ->pluck('id');
        foreach ($userIds as $userId) {
            DB::table('branch_user')->insertOrIgnore([
                'branch_id' => $branchId,
                'user_id'   => $userId,
            ]);
        }
    }
}
