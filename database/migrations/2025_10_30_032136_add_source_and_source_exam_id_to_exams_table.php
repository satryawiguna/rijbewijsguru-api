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
        Schema::table('exams', function (Blueprint $table) {
            $table->enum('source_type', ['BUILT_IN', 'EXTERNAL'])->default('BUILT_IN')->after('id');
            $table->unsignedBigInteger('source_exam_id')->nullable()->after('source_type');
            $table->foreign('source_exam_id')->references('id')->on('source_questions')->onDelete('set null');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('exams', function (Blueprint $table) {
            $table->dropForeign(['source_exam_id']);
            $table->dropColumn(['source_type', 'source_exam_id']);
        });
    }
};
