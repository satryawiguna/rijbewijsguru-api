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
            $table->timestamp('updated_at')->nullable()->after('created_at');
            $table->timestamp('invitation_expires_at')->nullable()->after('updated_at');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('partner_students', function (Blueprint $table) {
            $table->dropColumn(['updated_at', 'invitation_expires_at']);
        });
    }
};
