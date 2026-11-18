<?php

namespace App\Services;

use App\Models\Billing;
use App\Models\Patient;
use App\Models\ServiceItem;
use App\Services\Billing\BillingService;
use Illuminate\Database\Eloquent\Model;

class ServiceRequestHandler
{
  public function __construct(private ?BillingService $billing = null)
  {
    $this->billing ??= app(BillingService::class);
  }

  public function handleServiceRequest($serviceName, $patientId, $serviceCategory, $billingRef, $qty, ?Model $serviceable = null)
  {
    $patient = Patient::find($patientId);

    if (!$patient) {
      return null;
    }

    $serviceable ??= $this->findServiceable($serviceName, $serviceCategory);

    if (!$serviceable) {
      return null;
    }

    return $this->billing->createCharge(
      $serviceable,
      $serviceCategory,
      $billingRef,
      $patient,
      (int) ($qty ?: 1),
      ['label' => $serviceName]
    );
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