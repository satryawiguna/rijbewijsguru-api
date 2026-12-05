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
        Schema::table('student_exam', function (Blueprint $table) {
            // Rename columns
            $table->renameColumn('first_intaken', 'taken_start_date');
            $table->renameColumn('last_intaken', 'taken_end_date');
            $table->renameColumn('total_time_intake', 'taken_time_duration');
        });

        Schema::table('student_exam', function (Blueprint $table) {
            // Drop is_passed column
            $table->dropColumn('is_passed');
            
            // Add new columns
            $table->integer('correct_answer_count')->nullable()->after('taken_time_duration');
            $table->integer('incorrect_answer_count')->nullable()->after('correct_answer_count');
            $table->decimal('score', 5, 2)->nullable()->after('incorrect_answer_count');
            
            // Update status enum to include LOCKED and OPEN
            $table->enum('status', ['LOCKED', 'OPEN', 'ON GOING', 'PASSED', 'FAILED'])->change();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('student_exam', function (Blueprint $table) {
            // Revert enum status
            $table->enum('status', ['ON GOING', 'FAILED', 'PASSED'])->change();
            
            // Drop new columns
            $table->dropColumn(['correct_answer_count', 'incorrect_answer_count', 'score']);
            
            // Add back is_passed column
            $table->boolean('is_passed')->default(false);
        });

        Schema::table('student_exam', function (Blueprint $table) {
            // Rename columns back
            $table->renameColumn('taken_start_date', 'first_intaken');
            $table->renameColumn('taken_end_date', 'last_intaken');
            $table->renameColumn('taken_time_duration', 'total_time_intake');
        });
    }
};
