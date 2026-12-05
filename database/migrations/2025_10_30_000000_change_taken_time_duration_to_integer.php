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
        // First, convert existing string values to integers by extracting the numeric part
        DB::statement("UPDATE student_exam SET taken_time_duration = CAST(SUBSTRING_INDEX(taken_time_duration, ' ', 1) AS UNSIGNED) WHERE taken_time_duration IS NOT NULL AND taken_time_duration != ''");

        Schema::table('student_exam', function (Blueprint $table) {
            // Change taken_time_duration from varchar to integer
            $table->integer('taken_time_duration')->nullable()->change();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('student_exam', function (Blueprint $table) {
            // Revert taken_time_duration back to varchar
            $table->string('taken_time_duration', 255)->nullable()->change();
        });

        // Convert back to string format
        DB::statement("UPDATE student_exam SET taken_time_duration = CONCAT(taken_time_duration, ' seconds') WHERE taken_time_duration IS NOT NULL");
    }
};