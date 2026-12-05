<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     * Refactors student_answers table:
     * 1. Renames 'answer' column to 'answer_text' with tinytext type
     * 2. Renames 'is_correct' column to 'result'
     */
    public function up(): void
    {
        Schema::table('student_answers', function (Blueprint $table) {
            // Rename answer to answer_text and change type to tinytext
            if (Schema::hasColumn('student_answers', 'answer')) {
                $table->renameColumn('answer', 'answer_text');
                $table->tinyText('answer_text')->nullable()->change();
            }

            // Rename is_correct to result
            if (Schema::hasColumn('student_answers', 'is_correct')) {
                $table->renameColumn('is_correct', 'result');
            }
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('student_answers', function (Blueprint $table) {
            // Rename back to original column names
            if (Schema::hasColumn('student_answers', 'answer_text')) {
                $table->renameColumn('answer_text', 'answer');
                $table->text('answer')->nullable()->change();
            }

            if (Schema::hasColumn('student_answers', 'result')) {
                $table->renameColumn('result', 'is_correct');
            }
        });
    }
};
