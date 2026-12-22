<?php

namespace App\Modules\DataMigration\Models;

use Illuminate\Database\Eloquent\Model;

class MigrationPatientMapping extends Model
{
    protected $connection = 'fmc_target';

    protected $table = 'migration_patient_mapping';

    protected $fillable = [
        'source_system',
        'source_patient_id',
        'source_patient_number',
        'target_patient_id',
        'target_patient_number',
        'match_method',
        'match_confidence',
        'status',
        'batch_id',
    ];
}
