<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class RadiologistEarning extends Model
{
    protected $fillable = [
        'radiologist_profile_id',
        'radiology_result_id',
        'ris_report_id',
        'amount',
        'status',
        'paid_at',
    ];

    protected $casts = [
        'amount' => 'decimal:2',
        'paid_at' => 'datetime',
    ];

    public function radiologistProfile()
    {
        return $this->belongsTo(RadiologistProfile::class);
    }

    public function radiologyResult()
    {
        return $this->belongsTo(RadiologyResult::class);
    }

    public function risReport()
    {
        return $this->belongsTo(RisReport::class);
    }

    public function markAsPaid()
    {
        $this->update([
            'status' => 'paid',
            'paid_at' => now(),
        ]);

        // Credit wallet
        $this->radiologistProfile->wallet->credit($this->amount);
    }
}
