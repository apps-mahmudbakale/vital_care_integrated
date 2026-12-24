<?php

namespace Database\Seeders;

use App\Models\RadiologyCategory;
use App\Models\RadiologyTest;
use Illuminate\Database\Seeder;

/**
 * Ophthalmic / optometric investigations.
 *
 * Seeds RadiologyTest records (the investigation catalogue used by charting,
 * radiology requests and billing) each with a reporting template. Templates
 * are HTML scaffolds the reporter completes; {{placeholders}} are available
 * for patient/visit merge fields.
 */
class OphthalmicInvestigationSeeder extends Seeder
{
    public function run(): void
    {
        $category = RadiologyCategory::firstOrCreate(['name' => 'OPHTHALMIC INVESTIGATIONS']);

        foreach ($this->tests() as $test) {
            // Match by name so re-runs update in place (and absorb any
            // earlier ad-hoc seeds of the same test under another category).
            $existing = RadiologyTest::where('name', $test['name'])->first();

            if ($existing) {
                $existing->update([
                    'radiology_category_id' => $category->id,
                    'price'                 => $test['price'],
                    'description'           => $test['description'],
                    'template'              => $test['template'],
                ]);
                continue;
            }

            RadiologyTest::create([
                'radiology_category_id' => $category->id,
                'name'                  => $test['name'],
                'price'                 => $test['price'],
                'description'           => $test['description'],
                'template'              => $test['template'],
            ]);
        }
    }

    private function tests(): array
    {
        return [
            [
                'name'        => 'Color Vision Test',
                'description' => 'Ishihara pseudoisochromatic plate screening for colour vision deficiency',
                'price'       => 0,
                'template'    => $this->colorVisionTemplate(),
            ],
            [
                'name'        => 'Visual Field Assessment',
                'description' => 'Perimetry / visual field screening for neurological and glaucomatous defects',
                'price'       => 0,
                'template'    => $this->visualFieldTemplate(),
            ],
            [
                'name'        => 'Optometry Test',
                'description' => 'Refraction and visual acuity assessment for spectacle correction',
                'price'       => 0,
                'template'    => $this->optometryTemplate(),
            ],
        ];
    }

    private function shell(string $title, string $body): string
    {
        return '<h4>' . e($title) . '</h4>'
            . '<p><strong>Patient:</strong> {{patient_name}} &nbsp;|&nbsp; '
            . '<strong>Hospital No:</strong> {{hospital_no}} &nbsp;|&nbsp; '
            . '<strong>Date:</strong> {{date}}</p>'
            . $body;
    }

    private function colorVisionTemplate(): string
    {
        return $this->shell('Color Vision Test Report', '
            <table border="1" cellpadding="6" cellspacing="0" style="border-collapse:collapse;width:100%;">
                <tr><td><strong>Test Method</strong></td><td>Ishihara Pseudoisochromatic Plates (38 plates)</td></tr>
                <tr><td><strong>Plates Correctly Identified</strong></td><td>___ / 38</td></tr>
                <tr><td><strong>Right Eye (OD)</strong></td><td>Normal / Deficient</td></tr>
                <tr><td><strong>Left Eye (OS)</strong></td><td>Normal / Deficient</td></tr>
                <tr><td><strong>Classification</strong></td><td>____________ (e.g. protan, deutan, tritan, acquired)</td></tr>
                <tr><td><strong>Clinical Notes</strong></td><td>&nbsp;</td></tr>
            </table>
            <p><strong>Impression:</strong> ________________________________________________</p>');
    }

    private function visualFieldTemplate(): string
    {
        return $this->shell('Visual Field Assessment Report', '
            <table border="1" cellpadding="6" cellspacing="0" style="border-collapse:collapse;width:100%;">
                <tr><td><strong>Test Method</strong></td><td>Confrontation / Automated Perimetry / Goldmann</td></tr>
                <tr><td><strong>Reliability Indices</strong></td><td>Fixation losses ___ | False positives ___ | False negatives ___</td></tr>
                <tr><td colspan="2"><strong>Right Eye (OD)</strong></td></tr>
                <tr><td>Mean Deviation (MD)</td><td>________ dB</td></tr>
                <tr><td>Pattern Standard Deviation (PSD)</td><td>________ dB</td></tr>
                <tr><td>Defect Pattern</td><td>None / Arcuate / Altitudinal / Central / Generalised / Hemianopic</td></tr>
                <tr><td colspan="2"><strong>Left Eye (OS)</strong></td></tr>
                <tr><td>Mean Deviation (MD)</td><td>________ dB</td></tr>
                <tr><td>Pattern Standard Deviation (PSD)</td><td>________ dB</td></tr>
                <tr><td>Defect Pattern</td><td>None / Arcuate / Altitudinal / Central / Generalised / Hemianopic</td></tr>
                <tr><td><strong>Neurological Signs</strong></td><td>&nbsp;</td></tr>
            </table>
            <p><strong>Impression:</strong> ________________________________________________</p>');
    }

    private function optometryTemplate(): string
    {
        return $this->shell('Optometry Report', '
            <table border="1" cellpadding="6" cellspacing="0" style="border-collapse:collapse;width:100%;">
                <tr><td rowspan="5"><strong>Unaided Visual Acuity</strong></td><td>Right Eye (OD)</td><td>6/___</td></tr>
                <tr><td>Left Eye (OS)</td><td>6/___</td></tr>
                <tr><td>Near Vision</td><td>___</td></tr>
                <tr><td><strong>Aided Visual Acuity (with correction)</strong></td><td>OD 6/___ &nbsp; OS 6/___</td></tr>
                <tr><td><strong>Pupillary Distance (PD)</strong></td><td>______ mm</td></tr>
            </table>
            <h5>Refraction</h5>
            <table border="1" cellpadding="6" cellspacing="0" style="border-collapse:collapse;width:100%;">
                <tr><th></th><th>Sphere (DS)</th><th>Cylinder (DC)</th><th>Axis</th><th>Add</th></tr>
                <tr><td><strong>Right Eye (OD)</strong></td><td>____</td><td>____</td><td>____</td><td>____</td></tr>
                <tr><td><strong>Left Eye (OS)</strong></td><td>____</td><td>____</td><td>____</td><td>____</td></tr>
            </table>
            <p><strong>Recommendation:</strong> ________________________________________________</p>
            <p><strong>Clinical Notes:</strong> ________________________________________________</p>');
    }
}
