<?php

namespace Database\Seeders;

use App\Models\DrugForm;
use App\Models\DrugManufacturer;
use App\Models\DrugUom;
use Illuminate\Database\Seeder;

class PharmacyDrugConfigurationSeeder extends Seeder
{
    public function run(): void
    {
        // Drug Forms
        $drugForms = [
            'Tablet', 'Capsule', 'Syrup', 'Suspension', 'Injection', 'Cream', 'Ointment', 'Drops', 'Suppository',
        ];

        foreach ($drugForms as $name) {
            DrugForm::firstOrCreate(
                ['name' => $name],
                ['description' => ucfirst($name) . ' form', 'is_active' => true]
            );
        }

        // Units of Measurement (UOM)
        $drugUoms = [
            ['name' => 'Tablet', 'abbreviation' => 'TAB', 'description' => 'Single dose unit'],
            ['name' => 'Capsule', 'abbreviation' => 'CAP', 'description' => 'Delayed-release unit'],
            ['name' => 'Bottle', 'abbreviation' => 'BOT', 'description' => 'Container for liquids/suspensions'],
            ['name' => 'Vial', 'abbreviation' => 'VIAL', 'description' => 'Single-dose container'],
            ['name' => 'Ampoule', 'abbreviation' => 'AMP', 'description' => 'Single-dose liquid'],
            ['name' => 'Sachet', 'abbreviation' => 'SACH', 'description' => 'Single-dose packet'],
            ['name' => 'Tube', 'abbreviation' => 'TUB', 'description' => 'Tube of topical preparation'],
            ['name' => 'Pack', 'abbreviation' => 'PKT', 'description' => 'Pack of multiple units'],
            ['name' => 'Piece', 'abbreviation' => 'PCS', 'description' => 'Single piece unit'],
            ['name' => 'Millilitre', 'abbreviation' => 'ML', 'description' => 'Volume unit'],
            ['name' => 'Litre', 'abbreviation' => 'L', 'description' => 'Volume unit'],
            ['name' => 'Gram', 'abbreviation' => 'G', 'description' => 'Weight unit'],
            ['name' => 'Kilogram', 'abbreviation' => 'KG', 'description' => 'Weight unit'],
        ];

        foreach ($drugUoms as $uom) {
            DrugUom::firstOrCreate(
                ['name' => $uom['name']],
                ['abbreviation' => $uom['abbreviation'], 'description' => $uom['description'], 'is_active' => true]
            );
        }

        // Manufacturers
        $drugManufacturers = [
            'Pfizer',
            'GlaxoSmithKline',
            'Novartis',
            'Roche',
            'Merck',
            'Abbott',
            'Sanofi',
            'Johnson & Johnson',
            'AstraZeneca',
            'Bayer',
            'Teva',
            'Lupin',
        ];

        foreach ($drugManufacturers as $name) {
            DrugManufacturer::firstOrCreate(
                ['name' => $name],
                ['description' => 'Pharmaceutical manufacturer', 'is_active' => true]
            );
        }

        $this->command->info('✓ Created drug forms, UOMs and manufacturers');
    }
}
