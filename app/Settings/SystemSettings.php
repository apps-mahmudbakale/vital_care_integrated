<?php

namespace App\Settings;

use Spatie\LaravelSettings\Settings;

class SystemSettings extends Settings
{
    public bool $show_laboratory;
    public bool $show_pharmacy;
    public bool $show_radiology;
    public bool $show_billing;
    public bool $show_reports;
    public bool $show_admission;
    public bool $show_appointments;
    public bool $show_video_call;
    public bool $show_patients;
    public bool $show_opticals;
    public bool $show_ophthalmology;
    public bool $show_dental;
    public bool $show_antenatal;
    public bool $show_dialysis;
    public bool $show_medical_reports;
    public bool $ris_mode_enabled;
    public bool $show_hr;
    public bool $show_branches;
    public ?string $ris_logo;
    
    public ?string $system_email;
    public ?string $system_phone;

    public string $system_name;
    public ?string $system_logo;
    public string $system_address;
    public string $hospital_number_prefix;
    public bool $auto_checkin;
    public bool $insurance_billers;
    public string $clinic_type;
    public string $billing_mode;

    public static function group(): string
    {
        return 'system';
    }
}
