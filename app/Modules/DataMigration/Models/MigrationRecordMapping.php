<?php

namespace App\Modules\DataMigration\Models;

use Illuminate\Database\Eloquent\Model;

class MigrationRecordMapping extends Model
{
    protected $connection = 'fmc_target';

    protected $table = 'migration_record_mapping';

    protected $fillable = [
        'source_system',
        'source_table',
        'source_record_id',
        'target_table',
        'target_record_id',
        'migration_batch_id',
        'status',
    ];
}
