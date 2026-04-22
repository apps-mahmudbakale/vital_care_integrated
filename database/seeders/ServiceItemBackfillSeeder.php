<?php

namespace Database\Seeders;

use App\Models\Bed;
use App\Models\Consumable;
use App\Models\DentalProcedure;
use App\Models\Dialysis;
use App\Models\Drug;
use App\Models\LabTest;
use App\Models\OphthalmologyProcedure;
use App\Models\Procedure;
use App\Models\RadiologyTest;
use App\Models\ServiceItem;
use App\Models\Specialty;
use Illuminate\Database\Seeder;

class ServiceItemBackfillSeeder extends Seeder
{
    private array $map = [
        Drug::class                  => 'pharmacy',
        LabTest::class               => 'lab',
        RadiologyTest::class         => 'radiology',
        Procedure::class             => 'procedures',
        Consumable::class            => 'consumables',
        Bed::class                   => 'bed',
        Specialty::class             => 'consultation',
        Dialysis::class              => 'dialysis',
        DentalProcedure::class       => 'dental',
        OphthalmologyProcedure::class => 'ophthalmology',
    ];

    public function run(): void
    {
        foreach ($this->map as $modelClass => $category) {
            $modelClass::chunk(100, function ($records) use ($modelClass, $category) {
                foreach ($records as $record) {
                    ServiceItem::firstOrCreate(
                        [
                            'serviceable_type' => $modelClass,
                            'serviceable_id'   => $record->id,
                        ],
                        [
                            'description' => $record->name,
                            'category'    => $category,
                        ]
                    );
                }
            });
        }
    }
}
