<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     * 
     * Refactors student_answers table:
     * 1. Drops the foreign key constraint on answer_id
     * 2. Renames answer_id column to answer and changes type to text (for comma-separated values)
     * 3. Drops the sequence column (no longer needed for question ordering)
     */
    public function up(): void
    {
        Schema::table('student_answers', function (Blueprint $table) {
            // Drop foreign key constraint on answer_id if it exists
            if (Schema::hasColumn('student_answers', 'answer_id')) {
                try {
                    $table->dropForeign(['answer_id']);
                } catch (\Exception $e) {
                    // Foreign key might not exist, continue
                }
            }
        });

        Schema::table('student_answers', function (Blueprint $table) {
            // Rename answer_id to answer and change type to text
            if (Schema::hasColumn('student_answers', 'answer_id')) {
                $table->text('answer')->nullable()->after('question_id');
                $table->dropColumn('answer_id');
            }
            
            // Drop sequence column
            if (Schema::hasColumn('student_answers', 'sequence')) {
                $table->dropColumn('sequence');
            }
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('student_answers', function (Blueprint $table) {
            // Restore sequence column
            $table->unsignedInteger('sequence')->after('question_id')->comment('Order of question presentation to student');
            
            // Restore answer_id column (string to match answers.id)
            $table->string('answer_id', 255)->nullable()->after('sequence');
            
            // Drop answer column
            if (Schema::hasColumn('student_answers', 'answer')) {
                $table->dropColumn('answer');
            }
        });

        Schema::table('student_answers', function (Blueprint $table) {
            // Restore foreign key constraint
            if (Schema::hasColumn('student_answers', 'answer_id')) {
                $table->foreign('answer_id')->references('id')->on('answers')->onDelete('set null');
            }
        });
    }
};
