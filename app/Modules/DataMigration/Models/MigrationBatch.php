<?php

namespace App\Modules\DataMigration\Models;

use Illuminate\Database\Eloquent\Model;

class MigrationBatch extends Model
{
    protected $connection = 'fmc_target';

    protected $table = 'migration_batches';

    protected $fillable = [
        'module',
        'status',
        'total_records',
        'processed_records',
        'successful_records',
        'skipped_records',
        'failed_records',
        'options',
        'started_at',
        'finished_at',
    ];

    protected $casts = [
        'options' => 'array',
        'started_at' => 'datetime',
        'finished_at' => 'datetime',
    ];
}
