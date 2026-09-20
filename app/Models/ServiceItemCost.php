<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ServiceItemCost extends Model
{
    protected $fillable = [
        'service_item_id', 'plan_id', 'price', 'follow_up', 'theatre',
        'anaesthesia', 'surgeon', 'other', 'co_pay', 'capitated',
    ];

    public function serviceItem() { return $this->belongsTo(ServiceItem::class); }
    public function plan()        { return $this->belongsTo(HmoPlan::class, 'plan_id'); }
}
