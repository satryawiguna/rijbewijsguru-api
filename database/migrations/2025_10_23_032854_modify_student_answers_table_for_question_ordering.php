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
        Schema::table('student_answers', function (Blueprint $table) {
            // Add sequence column for question ordering if it doesn't exist
            if (!Schema::hasColumn('student_answers', 'sequence')) {
                $table->unsignedInteger('sequence')->after('question_id')->comment('Order of question presentation to student');
            }
            
            // Add answer_id column (nullable) to store the selected answer - must match answers.id type (string)
            if (!Schema::hasColumn('student_answers', 'answer_id')) {
                $table->string('answer_id', 255)->nullable()->after('question_id');
            }
            
            // Make is_correct nullable since it's set after student submits answer
            $table->boolean('is_correct')->nullable()->change();
        });

        // Add foreign key separately to avoid duplicate key errors
        if (Schema::hasColumn('student_answers', 'answer_id')) {
            try {
                Schema::table('student_answers', function (Blueprint $table) {
                    $table->foreign('answer_id')->references('id')->on('answers')->onDelete('set null');
                });
            } catch (\Exception $e) {
                // Foreign key might already exist, ignore error
            }
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('student_answers', function (Blueprint $table) {
            if (Schema::hasColumn('student_answers', 'answer_id')) {
                try {
                    $table->dropForeign(['answer_id']);
                } catch (\Exception $e) {
                    // Foreign key might not exist, continue
                }
                $table->dropColumn('answer_id');
            }
            if (Schema::hasColumn('student_answers', 'sequence')) {
                $table->dropColumn('sequence');
            }
            // Note: Cannot revert nullable change back to required in down migration
        });
    }
};
