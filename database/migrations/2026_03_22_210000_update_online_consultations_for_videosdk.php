<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('online_consultations', function (Blueprint $table) {
            $table->foreignId('doctor_id')->nullable()->after('patient_id')->constrained('users')->nullOnDelete();
            $table->enum('consultation_type', ['instant', 'scheduled'])->default('instant')->after('doctor_id');
            $table->timestamp('scheduled_at')->nullable()->after('consultation_type');
            $table->string('meeting_id')->nullable()->after('scheduled_at');
            $table->text('meeting_token')->nullable()->after('meeting_id');
        });
    }

    public function down(): void
    {
        Schema::table('online_consultations', function (Blueprint $table) {
            $table->dropForeign(['doctor_id']);
            $table->dropColumn(['doctor_id', 'consultation_type', 'scheduled_at', 'meeting_id', 'meeting_token']);
        });
    }
};
