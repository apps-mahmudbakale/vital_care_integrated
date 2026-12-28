<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Role;
use Spatie\Permission\Models\Permission;
use App\Models\User;

class RolesAndPermissionsSeeder extends Seeder
{
  /**
   * Run the database seeds.
   */
  public function run()
  {
    // Reset cached permissions
    app()[\Spatie\Permission\PermissionRegistrar::class]->forgetCachedPermissions();

    // Permission types
    $permissions = [
      'create',
      'read',
      'update',
      'delete',
    ];

    // Role names
    $roles = [
      'super-admin',
      'admin',
      'user',
      'patient',
      'radiologist',
      'front-desk',
    ];

    // Entities requiring CRUD permissions
    $entities = [
      'users',
      'roles',
      'laboratory',
      'pharmacy',
      'radiology',
      'billing',
      'report',
      'admission',
      'appointments',
      'patients',
      'opticals',
      'settings',
      'ris',
      'radiologists',
      'procedures',
      'antenatal',
      'consumable-requests',
      'dialysis',
      'medical-report',
      'ophthalmology',
      'dental',
      'online-consultations',
    ];

    // Create CRUD permissions
    foreach ($permissions as $permission) {
      foreach ($entities as $entity) {
        Permission::firstOrCreate([
          'name' => "$permission-$entity",
        ]);
      }
    }

    // Create special single permission: check-in
    Permission::firstOrCreate(['name' => 'check-in']);

    // Queue permissions
    Permission::firstOrCreate(['name' => 'view-queue']);

    // Medical report workflow permissions (findings/approval are doctor-only)
    Permission::firstOrCreate(['name' => 'approve-medical-report']);
    Permission::firstOrCreate(['name' => 'cancel-medical-report']);

    // Clinical charting — only privileged clinical staff may chart patients
    Permission::firstOrCreate(['name' => 'chart-patients']);

    // Front desk may raise optical exam requests but not perform/view exams
    Permission::firstOrCreate(['name' => 'request-optometry']);

    // Billing sensitivity — tabs/actions beyond basic debtors/creditors
    Permission::firstOrCreate(['name' => 'billing-sensitive']);
    Permission::firstOrCreate(['name' => 'approve-refunds']);

    // Create roles
    foreach ($roles as $roleName) {
      Role::firstOrCreate(['name' => $roleName]);
    }

    // Assign all permissions to admin role
    $admin = Role::where('name', 'admin')->first();
    $admin->syncPermissions(Permission::all());

    // super-admin gets all permissions too
    $superAdmin = Role::where('name', 'super-admin')->first();
    $superAdmin->syncPermissions(Permission::all());

    // Assign admin role to user ID 1 if exists
    $user = User::find(1);
    if ($user) {
      $user->assignRole('admin');
    }

    // Front desk: registration, scheduling, payments, consumables workflow and
    // service requests — no clinical charting or exam access.
    $frontDesk = Role::where('name', 'front-desk')->first();
    if ($frontDesk) {
      $frontDesk->syncPermissions([
        'create-patients', 'read-patients',
        'create-appointments', 'read-appointments', 'update-appointments',
        'create-billing', 'read-billing',
        'create-consumable-requests', 'read-consumable-requests', 'update-consumable-requests',
        'request-optometry', 'check-in', 'view-queue',
      ]);
    }
  }
}
