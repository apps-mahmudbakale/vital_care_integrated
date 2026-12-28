<?php

namespace App\Models;

use App\Traits\BranchAware;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Patient extends Model
{
    use HasFactory, BranchAware, SoftDeletes;

    protected $fillable = [
        'user_id',
        'photo',
        'branch_id',
        'hospital_no',
        'middlename',
        'phone',
        'date_of_birth',
        'gender',
        'religion_id',
        'occupation',
        'marital_status',
        'tribe',
        'state_of_residence',
        'lga_of_residence',
        'state_of_origin',
        'lga_of_origin',
        'residential_address',
        'disability',
        'next_of_kin_name',
        'next_of_kin_relationship',
        'next_of_kin_phone',
        'next_of_kin_address',
        'hmo_id',
        'dependent',
        'principal_id',
        'hmo_plan_id',
        'member_no',
        'plan_valid_from',
        'plan_valid_to',
        'tag_id',
    ];

    protected $casts = [
        'plan_valid_from' => 'date',
        'plan_valid_to'   => 'date',
    ];

    public function getPhotoUrlAttribute(): ?string
    {
        return $this->photo ? '/storage/' . $this->photo : null;
    }

    public function hmoPlan()
    {
        return $this->belongsTo(HmoPlan::class, 'hmo_plan_id');
    }

    public function admissions()
    {
        return $this->hasMany(Admission::class);
    }

    public function activeAdmission()
    {
        return $this->hasOne(Admission::class)->where('status', 'admitted')->latest();
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }


    public function getAge()
    {
        return Carbon::parse($this->date_of_birth)->age . " yrs";
    }

    public function religion()
    {
        return $this->belongsTo(Religion::class);
    }

    public function assignedTags()
    {
        return $this->hasMany(PatientTags::class);
    }

    public function hmo()
    {
        return $this->hasOne(HmoGroup::class, 'id');
    }

    public function state()
    {
        return $this->belongsTo(State::class);
    }


    public function isCheckedInToday()
    {
        $today = Carbon::today();
        return $this->checkIns()->whereDate('check_in_date', $today)->exists();
    }

    public function checkIns()
    {
        return $this->hasMany(CheckIn::class);
    }

    public function appointments()
    {
        return $this->hasMany(Appointment::class);
    }
    public function wallet()
    {
        return $this->hasOne(Wallet::class);
    }

    public function transactions()
    {
        return $this->hasManyThrough(WalletTransaction::class, Wallet::class);
    }

    public function vitals()
    {
        return $this->hasMany(Vital::class);
    }

    public function allergies()
    {
        return $this->hasMany(Allergy::class);
    }

    public function diagnoses()
    {
        return $this->hasMany(Diagnosis::class);
    }

    public function depositToWallet($amount)
    {
        $this->wallet->balance += $amount;
        $this->wallet->save();
    }

    public function withdrawFromWallet($amount)
    {
        if ($this->wallet->balance < $amount) {
            throw new \Exception('Insufficient balance');
        }

        $this->wallet->balance -= $amount;
        $this->wallet->save();
    }

    public function hasSufficientBalance($amount)
    {
        return $this->wallet->balance >= $amount;
    }

    public function lastVisitMoreThanFiveDays()
    {
        $lastVisit = $this->checkIns()->latest()->first(); // Assuming you have a `visits` relationship

        if (!$lastVisit) {
            return true; // If no visits, allow check-in
        }

        return now()->diffInDays($lastVisit->created_at) > 5;
    }


    public function billings()
    {
        return $this->hasMany(Billing::class, 'user_id');
    }

    public function sponsoredBillings()
    {
        return $this->hasMany(Billing::class, 'payer_id');
    }

    public function outstandingBalance()
    {
        return $this->billings()->unsettled()->sum('payable_amount');
    }

    public function documents()
    {
        return $this->hasMany(PatientDocument::class);
    }

    public function antenatalEnrollments()
    {
        return $this->hasMany(AntenatalEnrollment::class);
    }

    public function activeAntenatalEnrollment()
    {
        return $this->hasOne(AntenatalEnrollment::class)->where('is_active', true)->latest();
    }

    public function antenatalVisits()
    {
        return $this->hasMany(AntenatalVisit::class);
    }

    public function activePlan(): ?HmoPlan
    {
        return app(\App\Services\Billing\BillingService::class)->activePlanFor($this);
    }

    public function insuranceBillings()
    {
        return $this->billings()->where('is_insurance_bill', true);
    }

    public function payableBalance(): float
    {
        return (float) $this->billings()
            ->unsettled()
            ->get()
            ->sum(fn (Billing $billing) => $billing->outstanding());
    }

    public function principal(): ?Patient
    {
        if (!$this->principal_id || strtolower((string) $this->dependent) !== 'yes') {
            return null;
        }

        return static::where('member_no', $this->principal_id)->first();
    }
}
