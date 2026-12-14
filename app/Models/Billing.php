<?php

namespace App\Models;

use App\Traits\BranchAware;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;
use App\Models\Branch;


class Billing extends Model
{
    use BranchAware, HasFactory;

    public const STATUS_UNPAID = 'unpaid';
    public const STATUS_PARTIALLY_PAID = 'partially_paid';
    public const STATUS_PAID = 'paid';
    public const STATUS_VOID = 'void';

    protected $fillable = [
        'service',
        'service_id',
        'service_item_id',
        'user_id',
        'quantity',
        'amount',
        'gross_amount',
        'covered_amount',
        'payable_amount',
        'co_pay_snapshot',
        'is_insurance_bill',
        'auth_code',
        'is_approved',
        'is_transferred',
        'transferred_at',
        'written_off_amount',
        'cancelled_reason',
        'payer_id',
        'plan_id',
        'admission_id',
        'dialysis_session_id',
        'patient_medical_report_id',
        'status',
        'bill_ref',
        'branch_id',
    ];

    protected $casts = [
        'amount'            => 'decimal:2',
        'gross_amount'      => 'decimal:2',
        'covered_amount'    => 'decimal:2',
        'payable_amount'    => 'decimal:2',
        'written_off_amount' => 'decimal:2',
        'co_pay_snapshot'   => 'integer',
        'is_insurance_bill' => 'boolean',
        'is_approved'       => 'boolean',
        'is_transferred'    => 'boolean',
        'transferred_at'    => 'datetime',
    ];

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function patient()
    {
        return $this->belongsTo(Patient::class, 'user_id', 'user_id');
    }

    public function payer()
    {
        return $this->belongsTo(Patient::class, 'payer_id', 'user_id');
    }

    public function plan(): BelongsTo
    {
        return $this->belongsTo(HmoPlan::class, 'plan_id');
    }

    public function admission(): BelongsTo
    {
        return $this->belongsTo(Admission::class);
    }

    public function dialysisSession(): BelongsTo
    {
        return $this->belongsTo(DialysisSession::class, 'dialysis_session_id');
    }

    public function patientMedicalReport(): BelongsTo
    {
        return $this->belongsTo(PatientMedicalReport::class, 'patient_medical_report_id');
    }

    public function sponsorAllocations(): HasMany
    {
        return $this->hasMany(SponsorPaymentAllocation::class);
    }

    public function serviceItem(): BelongsTo
    {
        return $this->belongsTo(ServiceItem::class);
    }

    public function payments(): HasMany
    {
        return $this->hasMany(Payment::class);
    }

    public function invoiceLines(): HasMany
    {
        return $this->hasMany(InvoiceLine::class);
    }

    public function isSettled(): bool
    {
        if (in_array($this->status, [self::STATUS_PAID, self::STATUS_VOID], true)) {
            return true;
        }

        $payable = $this->payable_amount !== null ? (float) $this->payable_amount : (float) $this->amount;
        $paid = (float) $this->payments()->sum('paying_amount');

        return $payable - $paid <= 0.001;
    }

    public function outstanding(): float
    {
        $payable = $this->payable_amount !== null ? (float) $this->payable_amount : (float) $this->amount;

        return max(0, round($payable - (float) $this->payments()->sum('paying_amount'), 2));
    }

    public function scopeUnsettled($query)
    {
        return $query->whereNotIn('status', [self::STATUS_PAID, self::STATUS_VOID]);
    }

    public function scopeInsurance($query)
    {
        return $query->where('is_insurance_bill', true);
    }

    public function scopeAwaitingReview($query)
    {
        return $query->insurance()->unsettled()->where('is_approved', false);
    }

    public function scopeApproved($query)
    {
        return $query->where('is_approved', true);
    }

    public function scopeForAdmission($query, $admissionId)
    {
        return $query->where('admission_id', $admissionId);
    }

    public function isReviewable(): bool
    {
        return $this->is_insurance_bill && !$this->is_approved && $this->status !== self::STATUS_VOID;
    }

    public function scopeOutstandingByPatient(Builder $query, array $filters = []): Builder
    {
        $paid = DB::table('payments')
            ->selectRaw('billing_id, SUM(paying_amount) AS paid')
            ->groupBy('billing_id');

        return $query
            ->withoutGlobalScope(\App\Models\Scopes\BranchScope::class)
            ->from('billings as b')
            ->join('patients as pat', 'pat.id', '=', 'b.user_id')
            ->join('users as u', 'u.id', '=', 'pat.user_id')
            ->leftJoin('hmo_plans as p', 'p.id', '=', 'pat.hmo_plan_id')
            ->leftJoinSub($paid, 'paid', 'paid.billing_id', '=', 'b.id')
            ->whereRaw('COALESCE(b.is_insurance_bill, 0) = 0')
            ->whereNotIn('b.status', ['paid', 'void'])
            ->when($filters['branch_id']  ?? null, fn ($q, $v) => $q->where('b.branch_id', $v))
            ->when($filters['patient_id'] ?? null, fn ($q, $v) => $q->where('pat.id', $v))
            ->when($filters['plan_id']    ?? null, fn ($q, $v) => $q->where('p.id', $v))
            ->selectRaw("
                pat.id AS patient_id, pat.hospital_no,
                CONCAT(u.firstname, ' ', u.lastname) AS patient_name, u.phone,
                p.id AS plan_id, p.name AS plan_name, p.code AS plan_code,
                IF(p.id IS NULL, 'No Plan', IF(p.is_insurance = 1, 'Insurance', 'Private')) AS plan_type,
                COUNT(b.id) AS bill_count,
                GROUP_CONCAT(b.id ORDER BY b.id SEPARATOR ',') AS billing_ids,
                SUM(COALESCE(b.payable_amount, b.amount)) AS total_billed,
                COALESCE(SUM(paid.paid), 0) AS total_paid,
                ROUND(SUM(COALESCE(b.payable_amount, b.amount)) - COALESCE(SUM(paid.paid), 0), 2) AS outstanding
            ")
            ->groupBy('pat.id', 'u.id', 'p.id')
            ->having('outstanding', '>', 0)
            ->orderByDesc('outstanding');
    }
}
