<?php

namespace Database\Seeders;

use App\Models\ICD10;
use Illuminate\Database\Seeder;

class ICD10Seeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $codes = [
            // Infectious diseases
            ['number' => 'A00', 'name' => 'Cholera', 'group' => 'Intestinal infectious diseases'],
            ['number' => 'A01', 'name' => 'Typhoid and paratyphoid fevers', 'group' => 'Intestinal infectious diseases'],
            ['number' => 'A09', 'name' => 'Infectious gastroenteritis and colitis', 'group' => 'Intestinal infectious diseases'],
            ['number' => 'A15', 'name' => 'Respiratory tuberculosis', 'group' => 'Tuberculosis'],
            ['number' => 'B15', 'name' => 'Hepatitis A', 'group' => 'Viral hepatitis'],
            ['number' => 'B16', 'name' => 'Acute hepatitis B', 'group' => 'Viral hepatitis'],
            ['number' => 'B24', 'name' => 'Unspecified human immunodeficiency virus [HIV] disease', 'group' => 'HIV'],
            ['number' => 'B50', 'name' => 'Plasmodium falciparum malaria', 'group' => 'Malaria'],

            // Neoplasms
            ['number' => 'C00', 'name' => 'Malignant neoplasm of lip', 'group' => 'Malignant neoplasms'],
            ['number' => 'C50', 'name' => 'Malignant neoplasm of breast', 'group' => 'Malignant neoplasms'],
            ['number' => 'C61', 'name' => 'Malignant neoplasm of prostate', 'group' => 'Malignant neoplasms'],

            // Endocrine, nutritional and metabolic
            ['number' => 'E10', 'name' => 'Insulin-dependent diabetes mellitus', 'group' => 'Diabetes mellitus'],
            ['number' => 'E11', 'name' => 'Non-insulin-dependent diabetes mellitus', 'group' => 'Diabetes mellitus'],
            ['number' => 'E14', 'name' => 'Unspecified diabetes mellitus', 'group' => 'Diabetes mellitus'],
            ['number' => 'E66', 'name' => 'Obesity', 'group' => 'Obesity'],

            // Mental health
            ['number' => 'F00', 'name' => 'Dementia in Alzheimer\'s disease', 'group' => 'Dementia'],
            ['number' => 'F32', 'name' => 'Depressive episode', 'group' => 'Mood disorders'],

            // Nervous system
            ['number' => 'G40', 'name' => 'Epilepsy', 'group' => 'Episodic and paroxysmal disorders'],
            ['number' => 'G43', 'name' => 'Migraine', 'group' => 'Migraine'],

            // Circulatory system
            ['number' => 'I10', 'name' => 'Essential (primary) hypertension', 'group' => 'Hypertension'],
            ['number' => 'I20', 'name' => 'Angina pectoris', 'group' => 'Ischemic heart diseases'],
            ['number' => 'I21', 'name' => 'Acute myocardial infarction', 'group' => 'Ischemic heart diseases'],
            ['number' => 'I50', 'name' => 'Heart failure', 'group' => 'Heart failure'],

            // Respiratory system
            ['number' => 'J00', 'name' => 'Acute nasopharyngitis [common cold]', 'group' => 'Acute upper respiratory infections'],
            ['number' => 'J02', 'name' => 'Acute pharyngitis', 'group' => 'Acute upper respiratory infections'],
            ['number' => 'J06', 'name' => 'Acute upper respiratory infection', 'group' => 'Acute upper respiratory infections'],
            ['number' => 'J20', 'name' => 'Acute bronchitis', 'group' => 'Bronchitis'],
            ['number' => 'J44', 'name' => 'Chronic obstructive pulmonary disease', 'group' => 'COPD'],
            ['number' => 'J45', 'name' => 'Asthma', 'group' => 'Asthma'],

            // Digestive system
            ['number' => 'K00', 'name' => 'Disorders of teeth and supporting structures', 'group' => 'Dental'],
            ['number' => 'K29', 'name' => 'Gastritis and duodenitis', 'group' => 'Gastritis'],
            ['number' => 'K35', 'name' => 'Acute appendicitis', 'group' => 'Appendicitis'],

            // Skin
            ['number' => 'L00', 'name' => 'Staphylococcal scalded skin syndrome', 'group' => 'Skin infections'],
            ['number' => 'L20', 'name' => 'Atopic dermatitis', 'group' => 'Dermatitis'],

            // Injury
            ['number' => 'S00', 'name' => 'Superficial injury of head', 'group' => 'Injuries to the head'],
            ['number' => 'S20', 'name' => 'Superficial injury of thorax', 'group' => 'Injuries to the thorax'],
        ];

        $created = 0;
        $skipped = 0;

        foreach ($codes as $code) {
            $existing = ICD10::where('number', $code['number'])->first();
            if (!$existing) {
                ICD10::create([
                    'number' => $code['number'],
                    'name' => $code['name'],
                    'group' => $code['group'],
                ]);
                $created++;
                $this->command->info('✓ Created: ' . $code['number'] . ' - ' . $code['name']);
            } else {
                $skipped++;
                $this->command->warn('⊘ Skipped (exists): ' . $code['number']);
            }
        }

        $this->command->info('');
        $this->command->info('Summary:');
        $this->command->info('  Created: ' . $created . ' ICD-10 codes');
        $this->command->info('  Skipped: ' . $skipped . ' codes (already exist)');
    }
}
