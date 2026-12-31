<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('radiology_results', function (Blueprint $table) {
            $table->boolean('is_rejected')->default(false)->after('is_approved');
            $table->foreignId('rejected_by')->nullable()->after('is_rejected')->constrained('users')->nullOnDelete();
            $table->timestamp('rejected_at')->nullable()->after('rejected_by');
            $table->text('rejection_reason')->nullable()->after('rejected_at');
        });
    }

    public function down(): void
    {
        Schema::table('radiology_results', function (Blueprint $table) {
            $table->dropConstrainedForeignId('rejected_by');
            $table->dropColumn(['is_rejected', 'rejected_at', 'rejection_reason']);
        });
    }
};
