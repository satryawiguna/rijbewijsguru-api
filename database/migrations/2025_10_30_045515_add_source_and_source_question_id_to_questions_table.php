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
        Schema::table('questions', function (Blueprint $table) {
            // Add source column first
            $table->enum('source_type', ['BUILT_IN', 'EXTERNAL'])->default('BUILT_IN')->after('id');
            // Add source_id column to match sources.id (bigint unsigned)
            $table->unsignedBigInteger('source_id')->nullable()->after('source_type');
            // Add foreign key constraint
            $table->foreign('source_id')->references('id')->on('sources')->onDelete('set null');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('questions', function (Blueprint $table) {
            $table->dropForeign(['source_id']);
            $table->dropColumn(['source_type', 'source_id']);
        });
    }
};
