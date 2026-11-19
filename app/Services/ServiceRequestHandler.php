<?php

namespace App\Services;

use App\Contracts\CoverageService;
use App\Models\AntenatalEnrollment;
use App\Models\AntenatalPackageItem;
use App\Models\AntenatalVisit;
use App\Models\Billing;
use App\Models\Patient;
use App\Models\ServiceItem;
use App\Services\AntenatalService;
use App\Services\Billing\BillingService;
use App\Services\Billing\PriceBreakdown;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;

class ServiceRequestHandler
{
  public function __construct(
    private ?BillingService $billing = null,
    private ?CoverageService $coverage = null
  ) {
    $this->billing ??= app(BillingService::class);
    $this->coverage ??= app(CoverageService::class);
  }

  /**
   * Charge a service. When an antenatal episode is supplied, an applicable
   * package item zero-rates the charge and records one usage ledger row.
   *
   * @param  bool  $onlyWhenCovered  Skip charging entirely unless the package covers it
   *                                  (used for pharmacy lines, which are normally billed at dispense).
   */
  public function handleServiceRequest(
    $serviceName,
    $patientId,
    $serviceCategory,
    $billingRef,
    $qty,
    ?Model $serviceable = null,
    ?AntenatalEnrollment $enrollment = null,
    bool $onlyWhenCovered = false,
    ?AntenatalVisit $visit = null
  ) {
    $patient = Patient::find($patientId);

    if (!$patient) {
      return null;
    }

    $serviceable ??= $this->findServiceable($serviceName, $serviceCategory);

    if (!$serviceable) {
      return null;
    }

    $category = (string) $serviceCategory;
    $quantity = (int) ($qty ?: 1);
    $coverage = $enrollment
      ? $this->coverage->checkCoverage((int) $patient->id, $category, (int) $serviceable->getKey())
      : null;
    $covered = is_array($coverage) && ($coverage['covered'] ?? false) === true;

    if ($onlyWhenCovered && !$covered) {
      return null;
    }

    $options = ['label' => $serviceName, 'branch_id' => $enrollment?->branch_id];

    if ($covered) {
      // The antenatal package, not the patient's HMO plan, pays for this line.
      // Keep it out of the insurance approval workflow; the usage ledger is
      // the record of the cover.
      $price = $this->billing->priceFor($serviceable, $patient, $quantity, $options);
      $options['breakdown'] = new PriceBreakdown(
        gross: $price->gross,
        covered: 0,
        payable: 0,
        coPay: 100,
        serviceItemId: $price->serviceItemId,
      );
    }

    return DB::transaction(function () use (
      $serviceable, $category, $billingRef, $patient, $quantity, $options,
      $coverage, $covered, $enrollment, $visit
    ) {
      $billing = $this->billing->createCharge(
        $serviceable,
        $category,
        $billingRef,
        $patient,
        $quantity,
        $options
      );

      if ($covered) {
        $item = AntenatalPackageItem::find($coverage['package_item_id'] ?? 0);

        if ($item && $enrollment) {
          app(AntenatalService::class)->recordUsage(
            $enrollment,
            $item,
            $category,
            (int) $serviceable->getKey(),
            $quantity,
            $visit,
            $billing
          );
        }
      }

      return $billing;
    });
  }

  private function findServiceable(string $serviceName, string $category): ?Model
  {
    $class = self::SECTION_MODEL[$category] ?? null;

    if ($class) {
      $found = $class::where('name', $serviceName)->first();

      if ($found) {
        return $found;
      }
    }

    // Fall back to the catalogue: the category disambiguates duplicate names
    $catalogueCategory = self::CATALOGUE_CATEGORY[$category] ?? null;

    if (!$catalogueCategory) {
      return null;
    }

    return ServiceItem::where('category', $catalogueCategory)
      ->where('description', $serviceName)
      ->first()?->serviceable;
  }

  private const CATALOGUE_CATEGORY = [
    'laboratory'    => 'lab',
    'lab'           => 'lab',
    'radiology'     => 'radiology',
    'pharmacy'      => 'pharmacy',
    'consumables'   => 'consumables',
    'consumable'    => 'consumables',
    'procedures'    => 'procedures',
    'procedure'     => 'procedures',
    'consultation'  => 'consultation',
    'consultations' => 'consultation',
    'bed'           => 'bed',
    'dialysis'      => 'dialysis',
  ];

  public function isBilled($serviceId, $serviceName, $ref)
  {
    $billing = Billing::where('service_id', $serviceId)
      ->where('service', $serviceName)
      ->where('bill_ref', $ref)
      ->first();

    return $billing && $billing->isSettled() ? '1' : '0';
  }

  /**
   * Resolve the model class backing a service name within a category.
   */
  public function detectServiceType($serviceName, ?string $category = null)
  {
    $class = $category ? (self::SECTION_MODEL[$category] ?? null) : null;

    if ($class && $class::where('name', $serviceName)->exists()) {
      return $class;
    }

    foreach (self::SECTION_MODEL as $modelClass) {
      if ($modelClass::where('name', $serviceName)->exists()) {
        return $modelClass;
      }
    }

    return null;
  }

  private const SECTION_MODEL = [
    'laboratory'    => \App\Models\LabTest::class,
    'radiology'     => \App\Models\RadiologyTest::class,
    'pharmacy'      => \App\Models\Drug::class,
    'consumables'   => \App\Models\Consumable::class,
    'procedures'    => \App\Models\Procedure::class,
    'consultation'  => \App\Models\Specialty::class,
    'bed'           => \App\Models\Bed::class,
    'dialysis'      => \App\Models\Dialysis::class,
  ];

  /**
   * Price a service for a patient without writing a charge.
   */
  public function calculateAmount($serviceType, $service, $qty, $patient = null)
  {
    if (!$service instanceof Model) {
      return 0;
    }

    $patient = $patient instanceof Patient ? $patient : ($patient ? Patient::find($patient) : null);

    return $this->billing->priceFor($service, $patient, (int) ($qty ?: 1))->payable;
  }
}
