<?php

namespace Database\Seeders;

// use Illuminate\Database\Console\Seeds\WithoutModelEvents;

use App\Models\Religion;
use Illuminate\Database\Seeder;
use Database\Seeders\AppointmentTypeSeeder;
use Database\Seeders\ClinicSeeder;
use Database\Seeders\SpecialtySeeder;
use Database\Seeders\DefaultBranchSeeder;

class DatabaseSeeder extends Seeder
{
  /**
   * Seed the application's database.
   */
  public function run(): void
  {
    $this->call(DefaultBranchSeeder::class);
    $this->call(UsersSeeder::class);
    $this->call(RolesAndPermissionsSeeder::class);

    // Seed religions before patients so religion_id FK is valid
    $religions = ['Islam', 'Christianity', 'Others'];
    foreach ($religions as $religion) {
      \App\Models\Religion::firstOrCreate(['name' => $religion]);
    }

    $this->call(PatientSeeder::class);
    $this->call(ServiceItemBackfillSeeder::class);
    $this->call(ServiceItemCostSeeder::class);
    $this->call(AppointmentTypeSeeder::class);
    $this->call(ClinicSeeder::class);
    $this->call(SpecialtySeeder::class);
    $this->call(OphthalmicInvestigationSeeder::class);
  }
}
