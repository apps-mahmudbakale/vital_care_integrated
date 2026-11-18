<?php

namespace App\Services\Billing;

class PriceBreakdown
{
    public function __construct(
        public readonly float $gross,
        public readonly float $covered,
        public readonly float $payable,
        public readonly int $coPay,
        public readonly ?int $planId = null,
        public readonly bool $coveredByPlan = false,
        public readonly ?int $serviceItemId = null,
    ) {}

    public static function selfPay(float $gross, ?int $serviceItemId = null): self
    {
        return new self(
            gross: round($gross, 2),
            covered: 0.0,
            payable: round($gross, 2),
            coPay: 100,
            planId: null,
            coveredByPlan: false,
            serviceItemId: $serviceItemId,
        );
    }

    public function fullyCovered(): bool
    {
        return $this->payable <= 0;
    }

    public function anyCovered(): bool
    {
        return $this->covered > 0;
    }
}
