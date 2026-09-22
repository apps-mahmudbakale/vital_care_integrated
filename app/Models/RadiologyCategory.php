<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class RadiologyCategory extends Model
{
    use HasFactory;

    // Standard DICOM modality codes
    public const MODALITIES = [
        'CR'  => 'CR – Computed Radiography',
        'CT'  => 'CT – Computed Tomography',
        'DX'  => 'DX – Digital Radiography',
        'ECG' => 'ECG – Electrocardiography',
        'ES'  => 'ES – Endoscopy',
        'MG'  => 'MG – Mammography',
        'MR'  => 'MR – Magnetic Resonance',
        'NM'  => 'NM – Nuclear Medicine',
        'PT'  => 'PT – PET Scan',
        'RF'  => 'RF – Radio Fluoroscopy',
        'US'  => 'US – Ultrasound',
        'XA'  => 'XA – X-Ray Angiography',
        'OT'  => 'OT – Other',
    ];

    protected $fillable = ['name', 'modality'];

    public function tests()
    {
        return $this->hasMany(RadiologyTest::class);
    }
}
