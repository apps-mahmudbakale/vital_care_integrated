<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class DialysisNote extends Model
{
    protected $fillable = ['dialysis_session_id', 'user_id', 'note'];

    public function session() { return $this->belongsTo(DialysisSession::class); }
    public function user()    { return $this->belongsTo(User::class); }
}
