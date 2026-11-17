<?php

namespace App\Services;

use App\Models\PharmacyAuditLog;
use Illuminate\Http\Request;

class PharmacyAuditService
{
    /**
     * Record a pharmacy audit event.
     */
    public function log(string $action, string $module = 'pharmacy', string $entityType = null, $entityId = null, ?string $description = null, array $metadata = []): PharmacyAuditLog
    {
        $user = auth()->user();

        $log = PharmacyAuditLog::create([
            'user_id'      => $user?->id,
            'action'       => $action,
            'module'       => $module,
            'entity_type' => $entityType,
            'entity_id'   => $entityId,
            'description' => $description ?? $action,
            'metadata'     => empty($metadata) ? null : $metadata,
            'ip_address'   => request()?->ip(),
            'user_agent'  => request()?->userAgent(),
        ]);

        return $log;
    }

    /**
     * Convenience methods for common pharmacy audit actions.
     */
    public function logDrugCreated($drugId, string $name): PharmacyAuditLog
    {
        return $this->log('drug_created', 'drug_catalog', 'drug', $drugId, "Drug created: {$name}");
    }

    public function logDrugUpdated($drugId, string $name, array $changes = []): PharmacyAuditLog
    {
        return $this->log('drug_updated', 'drug_catalog', 'drug', $drugId, "Drug updated: {$name}", $changes);
    }

    public function logDrugDeactivated($drugId, string $name): PharmacyAuditLog
    {
        return $this->log('drug_deactivated', 'drug_catalog', 'drug', $drugId, "Drug deactivated: {$name}");
    }

    public function logDrugReactivated($drugId, string $name): PharmacyAuditLog
    {
        return $this->log('drug_reactivated', 'drug_catalog', 'drug', $drugId, "Drug reactivated: {$name}");
    }

    public function logPrescriptionCreated($drugRequestId, $patientId, $billRef): PharmacyAuditLog
    {
        return $this->log('prescription_created', 'pharmacy', 'drug_request', $drugRequestId, 'Prescription created', [
            'patient_id' => $patientId,
            'bill_ref'   => $billRef,
        ]);
    }

    public function logPrescriptionCancelled($drugRequestId, $patientId, string $reason = null): PharmacyAuditLog
    {
        return $this->log('prescription_cancelled', 'pharmacy', 'drug_request', $drugRequestId, 'Prescription cancelled', [
            'patient_id' => $patientId,
            'reason'     => $reason,
        ]);
    }

    public function logDispensing($drugRequestId, $patientId, int $quantity, array $allocations = []): PharmacyAuditLog
    {
        return $this->log('dispensing_completed', 'pharmacy', 'drug_request', $drugRequestId, 'Dispensing completed', [
            'patient_id' => $patientId,
            'quantity'   => $quantity,
            'allocations' => $allocations,
        ]);
    }

    public function logCollection($drugRequestId, $patientId, int $quantity): PharmacyAuditLog
    {
        return $this->log('collection_recorded', 'pharmacy', 'drug_request', $drugRequestId, 'Medication collected', [
            'patient_id' => $patientId,
            'quantity'   => $quantity,
        ]);
    }

    public function logStockMovement($batchId, int $quantity, string $type, $drugRequestId = null, $patientId = null): PharmacyAuditLog
    {
        return $this->log($type, 'inventory', 'drug_batch', $batchId, 'Stock movement recorded', [
            'drug_batch_id'   => $batchId,
            'drug_request_id' => $drugRequestId,
            'patient_id'      => $patientId,
            'quantity'        => $quantity,
        ]);
    }
}
