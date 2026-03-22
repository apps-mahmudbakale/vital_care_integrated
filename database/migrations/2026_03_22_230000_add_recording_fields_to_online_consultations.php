<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('online_consultations', function (Blueprint $table) {
            $table->string('recording_status')->nullable()->after('meeting_token'); // recording, stopped, ready
            $table->text('recording_url')->nullable()->after('recording_status');
        });
    }

    public function down(): void
    {
        Schema::table('online_consultations', function (Blueprint $table) {
            $table->dropColumn(['recording_status', 'recording_url']);
        });
    }
};
