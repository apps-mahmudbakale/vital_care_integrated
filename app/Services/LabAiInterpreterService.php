<?php

namespace App\Services;

use App\Models\LabRequest;
use Illuminate\Support\Facades\Http;

class LabAiInterpreterService
{
    /**
     * Generate AI interpretation for a given lab request.
     *
     * @param LabRequest $labRequest
     * @return array
     */
    public function generate(LabRequest $labRequest): array
    {
        // Fetch results and patient context
        $labRequest->load(['patient.user', 'test.template', 'result.items.templateItem.parameter']);
        
        $patient = $labRequest->patient;
        $testName = $labRequest->test->name;
        $results = $labRequest->result->items->map(function ($item) {
            return [
                'parameter' => $item->templateItem->parameter->name,
                'value' => $item->value,
                'unit' => $item->templateItem->unit,
                'reference' => $item->templateItem->reference,
            ];
        })->toArray();

        return $this->generateFromData($testName, $results, $patient);
    }

    public function generateFromData($testName, array $results, $patient = null): array
    {
        return $this->mockAiResponse($testName, $results, $patient);
    }

    /**
     * Mock AI response generation.
     */
    private function mockAiResponse($testName, $results, $patient): array
    {
        // Simulate processing delay
        sleep(1);

        $abnormalities = [];
        foreach ($results as $result) {
            // Simple logic to simulate finding abnormalities
            // This is purely for demonstration purposes
            if (is_numeric($result['value']) && str_contains($result['reference'], '-')) {
                $parts = explode('-', $result['reference']);
                if (count($parts) == 2) {
                    $min = (float) trim($parts[0]);
                    $max = (float) trim($parts[1]);
                    $val = (float) $result['value'];
                    if ($val < $min || $val > $max) {
                        $abnormalities[] = "{$result['parameter']} is " . ($val < $min ? 'low' : 'high');
                    }
                }
            }
        }

        $isCritical = count($abnormalities) > 0 && rand(0, 10) > 8; // Randomly critical for demo

        return [
            'technical_comment' => "Analysis of {$testName} reveals " . (empty($abnormalities) ? "parameters within normal limits." : "abnormalities in: " . implode(', ', $abnormalities) . "."),
            'clinical_interpretation' => empty($abnormalities) 
                ? "Results are consistent with normal physiological function. No immediate clinical intervention required." 
                : "Results suggest potential underlying pathology related to observed abnormalities. Clinical correlation with patient symtoms is recommended.",
            'patient_explanation' => empty($abnormalities)
                ? "Your test results are normal and show no signs of concern. Keep up the good work!"
                : "Some values in your test were outside the standard range. This doesn't always mean something is wrong, but your doctor will discuss what this means for your health.",
            'critical_alert' => $isCritical,
        ];
    }
}
