<?php

namespace Tests\Unit;

use App\Models\AntenatalEnrollment;
use Illuminate\Support\Carbon;
use Tests\TestCase;

class AntenatalEnrollmentTest extends TestCase
{
    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    public function test_edd_is_lmp_plus_280_days(): void
    {
        $enrollment = new AntenatalEnrollment(['lmp' => '2026-01-01']);

        $this->assertSame('2026-10-08', $enrollment->edd->toDateString());
    }

    public function test_edd_is_null_without_lmp(): void
    {
        $this->assertNull((new AntenatalEnrollment())->edd);
    }

    public function test_gestational_age_counts_completed_weeks_since_lmp(): void
    {
        Carbon::setTestNow('2026-01-29 12:00:00');

        $enrollment = new AntenatalEnrollment(['lmp' => '2026-01-01']);

        $this->assertSame(28, $enrollment->gestational_age_days);
        $this->assertSame(4, $enrollment->gestational_age_weeks);
        $this->assertSame('4 wks', $enrollment->gestational_age);
    }

    public function test_gestational_age_is_zero_for_future_lmp(): void
    {
        Carbon::setTestNow('2026-01-01 12:00:00');

        $enrollment = new AntenatalEnrollment(['lmp' => '2026-02-01']);

        $this->assertSame(0, $enrollment->gestational_age_days);
        $this->assertSame('0 wks', $enrollment->gestational_age);
    }

    public function test_obstetric_labels_follow_the_agreed_integer_mapping(): void
    {
        $enrollment = new AntenatalEnrollment([
            'gravida' => 1,
            'parity' => 0,
            'current_pregnancy' => '1',
        ]);

        $this->assertSame('Primi gravida (G1)', $enrollment->gravida_label);
        $this->assertSame('Zero (P0)', $enrollment->parity_label);
        $this->assertSame('Single', $enrollment->current_pregnancy_label);

        $enrollment->gravida = 12;
        $enrollment->parity = 11;
        $enrollment->current_pregnancy = '>4';

        $this->assertSame('Twelvth gravida (G12)', $enrollment->gravida_label);
        $this->assertSame('Eleventh para (P11)', $enrollment->parity_label);
        $this->assertSame('Other', $enrollment->current_pregnancy_label);
    }

    public function test_unmapped_counts_fall_back_to_plain_codes(): void
    {
        $enrollment = new AntenatalEnrollment(['gravida' => 15, 'parity' => 14]);

        $this->assertSame('G15', $enrollment->gravida_label);
        $this->assertSame('P14', $enrollment->parity_label);
    }
}
