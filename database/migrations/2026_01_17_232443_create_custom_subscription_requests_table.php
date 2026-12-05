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
        Schema::create('custom_subscription_requests', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->string('request_code')->unique();
            $table->string('email')->index();
            $table->string('partner_name');
            $table->string('kvk');
            $table->integer('requested_slots');
            $table->text('notes')->nullable();
            $table->enum('status', ['pending', 'approved', 'rejected'])->default('pending');
            $table->uuid('user_id')->nullable()->index();
            $table->uuid('plan_id')->nullable()->index();
            $table->uuid('subscription_id')->nullable()->index();
            $table->integer('approved_slots')->nullable();
            $table->decimal('approved_price', 10, 2)->nullable();
            $table->uuid('approved_by')->nullable();
            $table->timestamp('approved_at')->nullable();
            $table->timestamps();

            $table->foreign('user_id')->references('id')->on('users')->onDelete('cascade');
            $table->foreign('plan_id')->references('id')->on('plans')->onDelete('set null');
            $table->foreign('approved_by')->references('id')->on('users')->onDelete('set null');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('custom_subscription_requests');
    }
};
