<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('queue_entries', function (Blueprint $table) {
            // generateQueueNumber() writes "YYYYMMDD-NNN"; an unsignedInteger column
            // silently stores 0 for that, so widen it to hold the real ticket number.
            $table->string('queue_number', 20)->nullable()->change();

            $table->foreignId('check_in_id')
                ->nullable()
                ->after('appointment_id')
                ->constrained('check_ins')
                ->nullOnDelete();

            $table->index(['check_in_id', 'service_type']);
        });
    }

    public function down(): void
    {
        Schema::table('queue_entries', function (Blueprint $table) {
            $table->dropIndex(['check_in_id', 'service_type']);
            $table->dropConstrainedForeignId('check_in_id');
            $table->unsignedInteger('queue_number')->nullable()->change();
        });
    }
};
