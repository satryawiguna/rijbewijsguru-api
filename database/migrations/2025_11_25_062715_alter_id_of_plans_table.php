<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        // Check and drop user_id foreign key if exists
        $userIdFk = DB::select("
            SELECT CONSTRAINT_NAME 
            FROM information_schema.TABLE_CONSTRAINTS 
            WHERE TABLE_SCHEMA = DATABASE() 
            AND TABLE_NAME = 'subscriptions' 
            AND CONSTRAINT_NAME = 'subscriptions_user_id_foreign'
        ");
        
        if (!empty($userIdFk)) {
            DB::statement('ALTER TABLE subscriptions DROP FOREIGN KEY subscriptions_user_id_foreign');
        }
        
        // Check and drop plan_id foreign key if exists
        $planIdFk = DB::select("
            SELECT CONSTRAINT_NAME 
            FROM information_schema.TABLE_CONSTRAINTS 
            WHERE TABLE_SCHEMA = DATABASE() 
            AND TABLE_NAME = 'subscriptions' 
            AND CONSTRAINT_NAME = 'subscriptions_plan_id_foreign'
        ");
        
        if (!empty($planIdFk)) {
            DB::statement('ALTER TABLE subscriptions DROP FOREIGN KEY subscriptions_plan_id_foreign');
        }
        
        // Check and drop unique constraint if exists
        $uniqueIndex = DB::select("
            SELECT INDEX_NAME 
            FROM information_schema.STATISTICS 
            WHERE TABLE_SCHEMA = DATABASE() 
            AND TABLE_NAME = 'subscriptions' 
            AND INDEX_NAME = 'subscriptions_user_id_plan_id_unique'
        ");
        
        if (!empty($uniqueIndex)) {
            DB::statement('ALTER TABLE subscriptions DROP INDEX subscriptions_user_id_plan_id_unique');
        }

        // Create a temporary mapping table to store old IDs and new UUIDs
        DB::statement('CREATE TEMPORARY TABLE IF NOT EXISTS plan_id_mapping (old_id SMALLINT UNSIGNED, new_id VARCHAR(255))');
        
        // Check if we need to populate the mapping table
        $mappingCount = DB::table('plan_id_mapping')->count();
        if ($mappingCount == 0) {
            // Generate UUIDs for existing plans and store the mapping
            $plans = DB::table('plans')->select('id')->get();
            foreach ($plans as $plan) {
                $newId = (string) \Illuminate\Support\Str::uuid();
                DB::table('plan_id_mapping')->insert([
                    'old_id' => $plan->id,
                    'new_id' => $newId
                ]);
            }
        }

        // Add new UUID column to plans table if it doesn't exist
        if (!Schema::hasColumn('plans', 'id_new')) {
            Schema::table('plans', function (Blueprint $table) {
                $table->string('id_new', 255)->nullable()->after('id');
            });
        }

        // Copy the new UUIDs to the new column
        DB::statement('UPDATE plans p INNER JOIN plan_id_mapping m ON p.id = m.old_id SET p.id_new = m.new_id WHERE p.id_new IS NULL');

        // Update subscriptions table with new UUIDs
        if (!Schema::hasColumn('subscriptions', 'plan_id_new')) {
            Schema::table('subscriptions', function (Blueprint $table) {
                $table->string('plan_id_new', 255)->nullable()->after('plan_id');
            });
        }

        DB::statement('UPDATE subscriptions s INNER JOIN plan_id_mapping m ON s.plan_id = m.old_id SET s.plan_id_new = m.new_id WHERE s.plan_id_new IS NULL');

        // Remove AUTO_INCREMENT from id column first
        DB::statement('ALTER TABLE plans MODIFY COLUMN id SMALLINT UNSIGNED NOT NULL');
        
        // Drop primary key
        DB::statement('ALTER TABLE plans DROP PRIMARY KEY');
        
        // Drop old id column and rename new column
        DB::statement('ALTER TABLE plans DROP COLUMN id');
        DB::statement('ALTER TABLE plans CHANGE COLUMN id_new id VARCHAR(255) NOT NULL');
        
        // Set the new id column as primary key
        DB::statement('ALTER TABLE plans ADD PRIMARY KEY (id)');

        // Drop old plan_id column from subscriptions and rename new column
        Schema::table('subscriptions', function (Blueprint $table) {
            $table->dropColumn('plan_id');
        });

        Schema::table('subscriptions', function (Blueprint $table) {
            $table->renameColumn('plan_id_new', 'plan_id');
        });

        // Ensure plan_id is VARCHAR(255) to match the new plans.id type
        DB::statement('ALTER TABLE subscriptions MODIFY COLUMN plan_id VARCHAR(255) NOT NULL');

        // Re-add foreign key constraints
        Schema::table('subscriptions', function (Blueprint $table) {
            $table->foreign('user_id')->references('id')->on('users')->onDelete('cascade');
            $table->foreign('plan_id')->references('id')->on('plans')->onDelete('cascade');
            // $table->unique(['user_id', 'plan_id']);
        });

        // Drop the temporary mapping table
        DB::statement('DROP TEMPORARY TABLE IF EXISTS plan_id_mapping');
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        // Check and drop user_id foreign key if exists
        $userIdFk = DB::select("
            SELECT CONSTRAINT_NAME 
            FROM information_schema.TABLE_CONSTRAINTS 
            WHERE TABLE_SCHEMA = DATABASE() 
            AND TABLE_NAME = 'subscriptions' 
            AND CONSTRAINT_NAME = 'subscriptions_user_id_foreign'
        ");
        
        if (!empty($userIdFk)) {
            DB::statement('ALTER TABLE subscriptions DROP FOREIGN KEY subscriptions_user_id_foreign');
        }
        
        // Check and drop plan_id foreign key if exists
        $planIdFk = DB::select("
            SELECT CONSTRAINT_NAME 
            FROM information_schema.TABLE_CONSTRAINTS 
            WHERE TABLE_SCHEMA = DATABASE() 
            AND TABLE_NAME = 'subscriptions' 
            AND CONSTRAINT_NAME = 'subscriptions_plan_id_foreign'
        ");
        
        if (!empty($planIdFk)) {
            DB::statement('ALTER TABLE subscriptions DROP FOREIGN KEY subscriptions_plan_id_foreign');
        }
        
        // Check and drop unique constraint if exists
        $uniqueIndex = DB::select("
            SELECT INDEX_NAME 
            FROM information_schema.STATISTICS 
            WHERE TABLE_SCHEMA = DATABASE() 
            AND TABLE_NAME = 'subscriptions' 
            AND INDEX_NAME = 'subscriptions_user_id_plan_id_unique'
        ");
        
        if (!empty($uniqueIndex)) {
            DB::statement('ALTER TABLE subscriptions DROP INDEX subscriptions_user_id_plan_id_unique');
        }

        // Change plans.id back to smallInteger
        Schema::table('plans', function (Blueprint $table) {
            $table->dropPrimary(['id']);
        });

        Schema::table('plans', function (Blueprint $table) {
            $table->smallInteger('id_old')->unsigned()->autoIncrement()->first();
        });

        Schema::table('plans', function (Blueprint $table) {
            $table->dropColumn('id');
        });

        Schema::table('plans', function (Blueprint $table) {
            $table->renameColumn('id_old', 'id');
        });

        // Change subscriptions.plan_id back to smallInteger
        Schema::table('subscriptions', function (Blueprint $table) {
            $table->smallInteger('plan_id_old')->unsigned()->after('user_id');
        });

        Schema::table('subscriptions', function (Blueprint $table) {
            $table->dropColumn('plan_id');
        });

        Schema::table('subscriptions', function (Blueprint $table) {
            $table->renameColumn('plan_id_old', 'plan_id');
        });

        // Re-add foreign key constraints
        Schema::table('subscriptions', function (Blueprint $table) {
            $table->foreign('user_id')->references('id')->on('users')->onDelete('cascade');
            $table->foreign('plan_id')->references('id')->on('plans')->onDelete('cascade');
            $table->unique(['user_id', 'plan_id']);
        });
    }
};
