<?php

namespace Database\Factories;

use App\Models\Branch;
use App\Models\Dialysis;
use App\Models\DialysisSession;
use App\Models\Patient;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\DialysisSession>
 */
class DialysisSessionFactory extends Factory
{
    public function definition(): array
    {
        return [
            'patient_id' => Patient::factory(),
            'dialysis_id' => Dialysis::factory(),
            'user_id' => null,
            'session_no' => 'DLS-' . fake()->unique()->numerify('##########'),
            'schedule' => DialysisSession::SCHEDULE_MORNING,
            'scheduled_at' => now()->addDay(),
            'status' => DialysisSession::STATUS_SCHEDULED,
            'branch_id' => fn () => session('active_branch_id') ?: Branch::factory(),
        ];
    }

    public function inProgress(): static
    {
        return $this->state(fn () => [
            'status' => DialysisSession::STATUS_IN_PROGRESS,
            'started_at' => now(),
        ]);
    }

    public function completed(): static
    {
        return $this->state(fn () => [
            'status' => DialysisSession::STATUS_COMPLETED,
            'started_at' => now()->subHours(4),
            'ended_at' => now(),
            'outcome' => DialysisSession::OUTCOME_SUCCESS,
        ]);
    }
}
