<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('cameras', function (Blueprint $table) {
            $table->unsignedInteger('consecutive_failures')->default(0)->after('status');
            $table->timestamp('last_checked_at')->nullable()->after('consecutive_failures');
            $table->boolean('last_ping_ok')->nullable()->after('last_checked_at');
        });
    }

    public function down(): void
    {
        Schema::table('cameras', function (Blueprint $table) {
            $table->dropColumn(['consecutive_failures', 'last_checked_at', 'last_ping_ok']);
        });
    }
};
