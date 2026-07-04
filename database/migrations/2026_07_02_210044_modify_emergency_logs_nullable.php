<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('emergency_logs', function (Blueprint $table) {
            $table->dropForeign(['vehicle_id']);
            $table->string('vehicle_id', 36)->nullable()->change();
            $table->unsignedBigInteger('user_id')->nullable()->change();
            $table->string('source', 20)->nullable()->after('status');
            $table->text('description')->nullable()->after('source');
        });
    }

    public function down(): void
    {
        Schema::table('emergency_logs', function (Blueprint $table) {
            $table->dropColumn(['source', 'description']);
            $table->string('vehicle_id', 36)->nullable(false)->change();
            $table->unsignedBigInteger('user_id')->nullable(false)->change();
            $table->foreign('vehicle_id')->references('id')->on('vehicles');
        });
    }
};
