<?php

namespace Database\Seeders;

use App\Models\Clinic;
use Illuminate\Database\Seeder;

class ClinicSeeder extends Seeder
{
    public function run(): void
    {
        $clinics = [
            ['name' => 'General Outpatient Clinic',   'location' => 'Ground Floor, Block A'],
            ['name' => 'Paediatrics Clinic',           'location' => 'First Floor, Block A'],
            ['name' => 'Obstetrics & Gynaecology',     'location' => 'Second Floor, Block A'],
            ['name' => 'Cardiology Clinic',            'location' => 'First Floor, Block B'],
            ['name' => 'Orthopaedics Clinic',          'location' => 'Ground Floor, Block B'],
            ['name' => 'Ophthalmology Clinic',         'location' => 'Second Floor, Block B'],
            ['name' => 'Dental Clinic',                'location' => 'Ground Floor, Block C'],
            ['name' => 'ENT Clinic',                   'location' => 'First Floor, Block C'],
            ['name' => 'Dermatology Clinic',           'location' => 'Second Floor, Block C'],
            ['name' => 'Neurology Clinic',             'location' => 'Third Floor, Block B'],
            ['name' => 'Radiology & Imaging',          'location' => 'Ground Floor, Block D'],
            ['name' => 'Physiotherapy Clinic',         'location' => 'First Floor, Block D'],
        ];

        foreach ($clinics as $clinic) {
            Clinic::firstOrCreate(['name' => $clinic['name']], $clinic);
        }
    }
}
