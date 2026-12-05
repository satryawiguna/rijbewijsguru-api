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
        Schema::table('partner_students', function (Blueprint $table) {
            $table->enum('status', ['PENDING', 'ACTIVE', 'SUSPENDED'])
                ->default('PENDING')
                ->after('student_id');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('partner_students', function (Blueprint $table) {
            $table->dropColumn('status');
        });
    }
};
