<?php

namespace App\Modules\DataMigration\Services;

use Illuminate\Support\Facades\Schema;

class MigrationSchema
{
    public const CONNECTION = 'fmc_target';

    public static function ensure(): void
    {
        $schema = Schema::connection(self::CONNECTION);

        if (! $schema->hasTable('migration_patient_mapping')) {
            $schema->create('migration_patient_mapping', function ($table) {
                $table->id();
                $table->string('source_system')->default('fmc_kumo');
                $table->unsignedBigInteger('source_patient_id');
                $table->string('source_patient_number')->nullable();
                $table->unsignedBigInteger('target_patient_id')->nullable();
                $table->string('target_patient_number')->nullable();
                $table->string('match_method')->nullable();
                $table->string('match_confidence')->nullable();
                $table->string('status')->default('pending'); // matched|created|review|failed|skipped
                $table->unsignedBigInteger('batch_id')->nullable();
                $table->timestamps();

                $table->unique(['source_system', 'source_patient_id']);
                $table->index('target_patient_id');
                $table->index('status');
            });
        }

        if (! $schema->hasTable('migration_record_mapping')) {
            $schema->create('migration_record_mapping', function ($table) {
                $table->id();
                $table->string('source_system')->default('fmc_kumo');
                $table->string('source_table');
                $table->unsignedBigInteger('source_record_id');
                $table->string('target_table');
                $table->unsignedBigInteger('target_record_id')->nullable();
                $table->unsignedBigInteger('migration_batch_id')->nullable();
                $table->string('status')->default('migrated'); // migrated|skipped|failed
                $table->timestamps();

                $table->unique(['source_system', 'source_table', 'source_record_id'], 'mig_record_unique');
                $table->index(['target_table', 'target_record_id']);
            });
        }

        if (! $schema->hasTable('migration_batches')) {
            $schema->create('migration_batches', function ($table) {
                $table->id();
                $table->string('module');
                $table->string('status')->default('running'); // running|paused|completed|failed
                $table->unsignedBigInteger('total_records')->default(0);
                $table->unsignedBigInteger('processed_records')->default(0);
                $table->unsignedBigInteger('successful_records')->default(0);
                $table->unsignedBigInteger('skipped_records')->default(0);
                $table->unsignedBigInteger('failed_records')->default(0);
                $table->json('options')->nullable();
                $table->timestamp('started_at')->nullable();
                $table->timestamp('finished_at')->nullable();
                $table->timestamps();
            });
        }

        if (! $schema->hasTable('migration_errors')) {
            $schema->create('migration_errors', function ($table) {
                $table->id();
                $table->unsignedBigInteger('batch_id')->nullable();
                $table->string('module');
                $table->string('source_table')->nullable();
                $table->unsignedBigInteger('source_record_id')->nullable();
                $table->text('message');
                $table->timestamps();

                $table->index(['module', 'source_table', 'source_record_id']);
            });
        }
    }
}
