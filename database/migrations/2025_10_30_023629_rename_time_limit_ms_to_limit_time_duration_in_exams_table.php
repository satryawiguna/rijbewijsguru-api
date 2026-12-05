<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('exams', function (Blueprint $table) {
            $table->renameColumn('time_limit_ms', 'limit_time_duration');
        });

        // Convert milliseconds to seconds
        DB::statement('UPDATE exams SET limit_time_duration = limit_time_duration / 1000');
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        // Convert seconds back to milliseconds
        DB::statement('UPDATE exams SET limit_time_duration = limit_time_duration * 1000');

        Schema::table('exams', function (Blueprint $table) {
            $table->renameColumn('limit_time_duration', 'time_limit_ms');
        });
    }
};
