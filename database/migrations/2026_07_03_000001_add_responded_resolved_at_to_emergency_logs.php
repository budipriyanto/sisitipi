<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('emergency_logs', function (Blueprint $table) {
            $table->timestamp('responded_at')->nullable()->after('description');
            $table->timestamp('resolved_at')->nullable()->after('responded_at');
        });
    }

    public function down(): void
    {
        Schema::table('emergency_logs', function (Blueprint $table) {
            $table->dropColumn(['responded_at', 'resolved_at']);
        });
    }
};
