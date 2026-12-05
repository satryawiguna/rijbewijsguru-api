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
            // Drop foreign key first if it exists
            if (Schema::hasColumn('student_answers', 'answer_id')) {
                try {
                    $table->dropForeign(['answer_id']);
                } catch (\Exception $e) {
                    // Foreign key might not exist, continue
                }
                $table->dropColumn('answer_id');
            }
        });
        
        // Recreate with correct type in a separate statement
        Schema::table('student_answers', function (Blueprint $table) {
            // Recreate with correct type (string to match answers.id)
            $table->string('answer_id', 255)->nullable()->after('sequence');
            
            // Add foreign key
            $table->foreign('answer_id')->references('id')->on('answers')->onDelete('set null');
        });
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
        });
    }
};
