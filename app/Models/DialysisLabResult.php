<?php

namespace App\Models;

use App\Traits\BranchAware;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class DialysisLabResult extends Model
{
    use BranchAware;

    public const TYPE_PRE = 'pre';
    public const TYPE_POST = 'post';

    protected $fillable = [
        'dialysis_session_id',
        'branch_id',
        'user_id',
        'type',
        'lab_test_id',
        'value',
    ];

    public function session(): BelongsTo
    {
        return $this->belongsTo(DialysisSession::class, 'dialysis_session_id');
    }

    public function test(): BelongsTo
    {
        return $this->belongsTo(LabTest::class, 'lab_test_id');
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
