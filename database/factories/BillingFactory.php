<?php

namespace Database\Factories;

use App\Models\Branch;
use App\Models\Patient;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\Billing>
 */
class BillingFactory extends Factory
{
    public function definition(): array
    {
        return [
            'user_id'           => User::factory(),
            'service'           => 'lab:Test Service',
            'service_id'        => $this->faker->numberBetween(1, 100),
            'quantity'          => 1,
            'bill_ref'          => 'BR-' . $this->faker->unique()->numberBetween(100000, 999999),
            'amount'            => 1000,
            'gross_amount'      => 1000,
            'covered_amount'    => 0,
            'payable_amount'    => 1000,
            'co_pay_snapshot'   => 100,
            'is_insurance_bill' => false,
            'status'            => 'unpaid',
            'payer_id'          => null,
            'branch_id'         => Branch::factory(),
        ];
    }

    public function forPatient(Patient $patient): static
    {
        return $this->state(fn () => [
            'user_id'   => $patient->id,
            'payer_id'  => $patient->id,
            'branch_id' => $patient->branch_id ?? Branch::factory(),
        ]);
    }
}
