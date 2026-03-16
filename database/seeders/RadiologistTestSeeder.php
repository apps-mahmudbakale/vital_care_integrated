<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\User;
use App\Models\RadiologistProfile;
use App\Models\RadiologistWallet;
use App\Models\Patient;
use App\Models\RadiologyRequest;
use App\Models\RadiologyTest;
use App\Models\Billing;
use Illuminate\Support\Str;

class RadiologistTestSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        // Check if we need to seed radiology tests first
        $testCount = RadiologyTest::count();
        if ($testCount < 5) {
            $this->command->info('Found only ' . $testCount . ' radiology tests. Seeding more tests...');
            $this->call(RadiologyTestSeeder::class);
            $this->command->info('');
        }

        // Create 4 radiologist users
        $radiologists = [];
        $radiologistData = [
            [
                'firstname' => 'Dr. Sarah',
                'lastname' => 'Johnson',
                'email' => 'sarah.johnson@hospital.com',
                'rate' => 5000,
                'license' => 'RAD-2024-001',
                'specialization' => 'Diagnostic Radiology'
            ],
            [
                'firstname' => 'Dr. Michael',
                'lastname' => 'Chen',
                'email' => 'michael.chen@hospital.com',
                'rate' => 6000,
                'license' => 'RAD-2024-002',
                'specialization' => 'Interventional Radiology'
            ],
            [
                'firstname' => 'Dr. Amina',
                'lastname' => 'Okafor',
                'email' => 'amina.okafor@hospital.com',
                'rate' => 5500,
                'license' => 'RAD-2024-003',
                'specialization' => 'Neuroradiology'
            ],
            [
                'firstname' => 'Dr. James',
                'lastname' => 'Williams',
                'email' => 'james.williams@hospital.com',
                'rate' => 7000,
                'license' => 'RAD-2024-004',
                'specialization' => 'Musculoskeletal Radiology'
            ],
        ];

        foreach ($radiologistData as $data) {
            // Create user
            $user = User::create([
                'firstname' => $data['firstname'],
                'lastname' => $data['lastname'],
                'email' => $data['email'],
                'password' => bcrypt('password'),
                'phone' => '080' . rand(10000000, 99999999),
            ]);

            // Create radiologist profile
            $profile = RadiologistProfile::create([
                'user_id' => $user->id,
                'rate_per_report' => $data['rate'],
                'license_number' => $data['license'],
                'specialization' => $data['specialization'],
                'is_active' => true,
            ]);

            // Create wallet
            RadiologistWallet::create([
                'radiologist_profile_id' => $profile->id,
                'balance' => 0,
            ]);

            $radiologists[] = $profile;
        }

        $this->command->info('Created 4 radiologists successfully!');

        // Get or create test patient
        $patient = Patient::first();
        if (!$patient) {
            $patientUser = User::create([
                'firstname' => 'Test',
                'lastname' => 'Patient',
                'email' => 'test.patient@example.com',
                'password' => bcrypt('password'),
                'phone' => '08012345678',
            ]);

            $patient = Patient::create([
                'user_id' => $patientUser->id,
                'hospital_no' => 'HN' . str_pad(rand(1, 9999), 6, '0', STR_PAD_LEFT),
                'date_of_birth' => now()->subYears(35),
                'blood_group' => 'O+',
                'genotype' => 'AA',
            ]);
        }

        // Get radiology tests
        $radiologyTests = RadiologyTest::all();
        if ($radiologyTests->isEmpty()) {
            $this->command->error('No radiology tests found. Please create radiology tests first.');
            return;
        }

        // If we have fewer than 5 tests, use what we have, otherwise pick variety
        $testsToUse = $radiologyTests->count() >= 5 
            ? $radiologyTests->random(min(5, $radiologyTests->count())) 
            : $radiologyTests;

        $this->command->info('Using ' . $testsToUse->count() . ' different radiology tests');

        // Create 10 radiology requests with varied clinical scenarios
        $priorities = ['Routine', 'Urgent', 'Emergency', 'Routine', 'Urgent', 'Routine', 'Emergency', 'Routine', 'Urgent', 'Routine'];
        
        // Clinical notes that match different imaging types
        $clinicalScenarios = [
            'Rule out fracture following trauma',
            'Suspected pneumonia - fever and cough for 5 days',
            'Follow-up post-operative assessment',
            'Chronic lower back pain - assess for disc herniation',
            'Pre-operative evaluation for elective surgery',
            'Motor vehicle accident - trauma protocol',
            'Suspected abdominal mass - palpable on examination',
            'Routine health screening',
            'Post-treatment follow-up - monitor progress',
            'Acute onset headache - rule out intracranial pathology',
        ];

        for ($i = 0; $i < 10; $i++) {
            // Cycle through available tests to ensure variety
            $test = $testsToUse[$i % $testsToUse->count()];
            $billRef = 'BILL-' . strtoupper(Str::random(10));
            
            $request = RadiologyRequest::create([
                'patient_id' => $patient->id,
                'radiology_test_id' => $test->id,
                'user_id' => User::where('email', '!=', 'test.patient@example.com')->first()->id,
                'priority' => $priorities[$i],
                'status' => 'Pending',
                'request_note' => $clinicalScenarios[$i],
                'request_ref' => $billRef,
                'study_instance_uid' => '1.2.840.113619.2.55.3.' . time() . '.' . rand(1000, 9999) . '.' . $i,
            ]);

            // Create billing record (mark as paid)
            Billing::create([
                'bill_ref' => $billRef,
                'service' => 'Radiology:' . $test->name,
                'service_id' => $test->id,
                'quantity' => 1,
                'amount' => $test->price ?? 10000,
                'payer_id' => $patient->id,
                'status' => 1, // Paid
                'user_id' => User::where('email', '!=', 'test.patient@example.com')->first()->id,
            ]);

            $this->command->info('Created radiology request #' . ($i + 1) . ': ' . $test->name);
        }

        $this->command->info('');
        $this->command->info('✓ Test data created successfully!');
        $this->command->info('');
        $this->command->info('Radiologists created:');
        foreach ($radiologistData as $data) {
            $this->command->info('  - ' . $data['firstname'] . ' ' . $data['lastname'] . ' (' . $data['email'] . ') - Rate: ₦' . $data['rate']);
        }
        $this->command->info('');
        $this->command->info('Login credentials for all radiologists:');
        $this->command->info('  Password: password');
        $this->command->info('');
        $this->command->info('Next steps:');
        $this->command->info('1. Go to Radiology Requests page');
        $this->command->info('2. For each request, click "Record Result / Findings"');
        $this->command->info('3. Select a radiologist and add findings');
        $this->command->info('4. Check the Radiologists page to see earnings');
        $this->command->info('5. View the Radiologists Report for analytics');
    }
}
