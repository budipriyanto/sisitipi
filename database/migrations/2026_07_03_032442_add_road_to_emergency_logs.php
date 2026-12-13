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
        if (Schema::hasColumn('emergency_logs', 'road')) {
            return;
        }

        Schema::table('emergency_logs', function (Blueprint $table) {
            $table->string('road')->nullable()->after('lng');
        });
    }

    public function down(): void
    {
        if (! Schema::hasColumn('emergency_logs', 'road')) {
            return;
        }

        Schema::table('emergency_logs', function (Blueprint $table) {
            $table->dropColumn('road');
        });
    }
};
