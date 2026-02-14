<?php

namespace App\Traits;

use App\Models\HmoServicePrice;
use App\Models\Patient;

trait HasHmoPricing
{
    /**
     * Get the price for a specific patient based on their HMO plan.
     *
     * @param Patient|null $patient
     * @return float
     */
    public function getPriceForPatient(?Patient $patient = null)
    {
        if (!$patient || !$patient->hmo_plan_id) {
            return (float) $this->price;
        }

        $hmoPrice = HmoServicePrice::where('hmo_plan_id', $patient->hmo_plan_id)
            ->where('service_id', $this->id)
            ->where('service_type', get_class($this))
            ->first();

        return $hmoPrice ? (float) $hmoPrice->price : (float) $this->price;
    }
}
