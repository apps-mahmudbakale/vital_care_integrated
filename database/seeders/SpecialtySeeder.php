<?php

namespace Database\Seeders;

use App\Models\Specialty;
use Illuminate\Database\Seeder;

class SpecialtySeeder extends Seeder
{
    public function run(): void
    {
        $specialties = [
            ['name' => 'General Practice',           'price' => 3000.00,  'follow_up_price' => 1500.00],
            ['name' => 'Paediatrics',                 'price' => 4000.00,  'follow_up_price' => 2000.00],
            ['name' => 'Obstetrics & Gynaecology',    'price' => 5000.00,  'follow_up_price' => 2500.00],
            ['name' => 'Cardiology',                  'price' => 8000.00,  'follow_up_price' => 4000.00],
            ['name' => 'Orthopaedics',                'price' => 7000.00,  'follow_up_price' => 3500.00],
            ['name' => 'Ophthalmology',               'price' => 6000.00,  'follow_up_price' => 3000.00],
            ['name' => 'Dentistry',                   'price' => 5000.00,  'follow_up_price' => 2500.00],
            ['name' => 'Ear, Nose & Throat (ENT)',    'price' => 6000.00,  'follow_up_price' => 3000.00],
            ['name' => 'Dermatology',                 'price' => 5500.00,  'follow_up_price' => 2750.00],
            ['name' => 'Neurology',                   'price' => 9000.00,  'follow_up_price' => 4500.00],
            ['name' => 'Radiology',                   'price' => 7500.00,  'follow_up_price' => 3750.00],
            ['name' => 'Physiotherapy',               'price' => 4000.00,  'follow_up_price' => 2000.00],
            ['name' => 'Psychiatry',                  'price' => 8000.00,  'follow_up_price' => 4000.00],
            ['name' => 'Endocrinology',               'price' => 8500.00,  'follow_up_price' => 4250.00],
            ['name' => 'Gastroenterology',            'price' => 8000.00,  'follow_up_price' => 4000.00],
        ];

        foreach ($specialties as $specialty) {
            Specialty::firstOrCreate(['name' => $specialty['name']], $specialty);
        }
    }
}
