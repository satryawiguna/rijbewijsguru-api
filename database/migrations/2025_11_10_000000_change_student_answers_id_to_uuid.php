<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

return new class extends Migration
{
    /**
     * Run the migrations.
     * Changes student_answers table id column from bigint to UUID string:
     * 1. Create temporary UUID column
     * 2. Generate UUIDs for existing records
     * 3. Drop old id column
     * 4. Rename UUID column to id
     * 5. Set as primary key
     */
    public function up(): void
    {
        // Step 1: Add temporary UUID column if it doesn't exist
        if (!Schema::hasColumn('student_answers', 'uuid_temp')) {
            Schema::table('student_answers', function (Blueprint $table) {
                $table->string('uuid_temp', 255)->nullable()->after('id');
            });
        }

        // Step 2: Generate UUIDs for all existing records that don't have one
        $studentAnswers = DB::table('student_answers')->whereNull('uuid_temp')->get();
        foreach ($studentAnswers as $studentAnswer) {
            DB::table('student_answers')
                ->where('id', $studentAnswer->id)
                ->update(['uuid_temp' => (string) Str::uuid()]);
        }

        // Step 3: Only drop primary key and id if id column still exists
        if (Schema::hasColumn('student_answers', 'id') && 
            DB::select("SHOW KEYS FROM student_answers WHERE Key_name = 'PRIMARY'")) {
            
            // Remove auto-increment first by modifying the column
            DB::statement('ALTER TABLE student_answers MODIFY id BIGINT UNSIGNED NOT NULL');
            
            Schema::table('student_answers', function (Blueprint $table) {
                $table->dropPrimary(['id']);
            });
        }
        
        // Step 4: Drop id column if it still exists
        if (Schema::hasColumn('student_answers', 'id')) {
            Schema::table('student_answers', function (Blueprint $table) {
                $table->dropColumn('id');
            });
        }

        // Step 5: Rename uuid_temp to id if uuid_temp exists
        if (Schema::hasColumn('student_answers', 'uuid_temp') && 
            !Schema::hasColumn('student_answers', 'id')) {
            Schema::table('student_answers', function (Blueprint $table) {
                $table->renameColumn('uuid_temp', 'id');
            });
        }

        // Step 6: Set id as primary key if not already set
        if (Schema::hasColumn('student_answers', 'id') && 
            !DB::select("SHOW KEYS FROM student_answers WHERE Key_name = 'PRIMARY'")) {
            Schema::table('student_answers', function (Blueprint $table) {
                $table->string('id', 255)->nullable(false)->change();
                $table->primary('id');
            });
        }
    }

    /**
     * Reverse the migrations.
     * WARNING: This will cause data loss as UUIDs cannot be converted back to sequential integers
     */
    public function down(): void
    {
        // Step 1: Drop primary key
        Schema::table('student_answers', function (Blueprint $table) {
            $table->dropPrimary(['id']);
        });

        // Step 2: Add temporary bigint column
        Schema::table('student_answers', function (Blueprint $table) {
            $table->bigIncrements('bigint_temp')->after('id');
        });

        // Step 3: Drop UUID id column
        Schema::table('student_answers', function (Blueprint $table) {
            $table->dropColumn('id');
        });

        // Step 4: Rename bigint_temp to id
        Schema::table('student_answers', function (Blueprint $table) {
            $table->renameColumn('bigint_temp', 'id');
        });

        // Step 5: Set as primary key (auto-increment will be enabled)
        // Note: This is already set via bigIncrements, no additional changes needed
    }
};
