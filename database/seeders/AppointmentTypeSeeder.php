<?php

namespace Database\Seeders;

use App\Models\AppointmentType;
use Illuminate\Database\Seeder;

class AppointmentTypeSeeder extends Seeder
{
    public function run(): void
    {
        $types = [
            ['name' => 'New Patient',        'duration' => 60,  'price' => 5000.00],
            ['name' => 'Follow-Up',          'duration' => 30,  'price' => 2500.00],
            ['name' => 'Routine Checkup',    'duration' => 30,  'price' => 3000.00],
            ['name' => 'Emergency',          'duration' => 45,  'price' => 8000.00],
            ['name' => 'Specialist Review',  'duration' => 45,  'price' => 6000.00],
            ['name' => 'Laboratory Review',  'duration' => 20,  'price' => 1500.00],
            ['name' => 'Procedure',          'duration' => 90,  'price' => 15000.00],
            ['name' => 'Telehealth',         'duration' => 30,  'price' => 2000.00],
            ['name' => 'Antenatal',          'duration' => 30,  'price' => 3500.00],
            ['name' => 'Vaccination',        'duration' => 15,  'price' => 1000.00],
        ];

        foreach ($types as $type) {
            AppointmentType::firstOrCreate(['name' => $type['name']], $type);
        }
    }
}
