<?php


namespace App\Models;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
class Wallet extends Model
{
  use HasFactory;

  protected $table = 'wallet';
  protected $fillable = ['patient_id', 'balance', 'credit_limit', 'credit_used', 'credit_expires_at'];

  protected $casts = [
      'balance'           => 'decimal:2',
      'credit_limit'      => 'decimal:2',
      'credit_used'       => 'decimal:2',
      'credit_expires_at' => 'datetime',
  ];

  /**
   * Available credit = limit minus what's already been used, only if not expired.
   */
  public function getAvailableCreditAttribute(): float
  {
      if (!$this->hasCreditActive()) return 0;
      return max(0, (float) $this->credit_limit - (float) $this->credit_used);
  }

  /**
   * Whether the patient has an active, non-expired credit limit.
   */
  public function hasCreditActive(): bool
  {
      if ((float) $this->credit_limit <= 0) return false;
      if ($this->credit_expires_at && $this->credit_expires_at->isPast()) return false;
      return true;
  }

  public function patient()
  {
    return $this->belongsTo(Patient::class);
  }

  public function transactions()
  {
    return $this->hasMany(WalletTransaction::class);
  }

}
