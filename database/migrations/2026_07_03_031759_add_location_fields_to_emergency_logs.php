<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('emergency_logs', function (Blueprint $table) {
            $table->string('road')->nullable()->after('lng');
            $table->string('desa')->nullable()->after('road');
            $table->string('kecamatan')->nullable()->after('desa');
        });
    }

    public function down(): void
    {
        Schema::table('emergency_logs', function (Blueprint $table) {
            $table->dropColumn(['road', 'desa', 'kecamatan']);
        });
    }
};
