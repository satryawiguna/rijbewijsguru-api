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
        Schema::table('users', function (Blueprint $table) {
            // 2FA verification code (6 digits)
            $table->string('two_factor_code', 6)->nullable();
            
            // When the 2FA code expires (10 minutes from generation)
            $table->timestamp('two_factor_expires_at')->nullable();
            
            // Number of failed 2FA attempts for rate limiting
            $table->unsignedTinyInteger('two_factor_attempts')->default(0);
            
            // Timestamp of last 2FA attempt for rate limiting
            $table->timestamp('two_factor_last_attempt_at')->nullable();
            
            // Index for performance on code lookup
            $table->index(['two_factor_code', 'two_factor_expires_at']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropIndex(['two_factor_code', 'two_factor_expires_at']);
            $table->dropColumn([
                'two_factor_code',
                'two_factor_expires_at', 
                'two_factor_attempts',
                'two_factor_last_attempt_at'
            ]);
        });
    }
};
