<?php

namespace Database\Seeders;

use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use App\Models\Setting;
class SettingSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        Setting::firstOrCreate(
            ['key' => 'exercise_passed_minimum_score'],
            ['value' => '70', 'created_at' => now()]
        );

        Setting::firstOrCreate(
            ['key' => 'show_external_question'],
            ['value' => '0', 'created_at' => now()]
        );

        Setting::firstOrCreate(
            ['key' => 'partner_student_suspend_minimum_days'],
            ['value' => '30', 'created_at' => now()]
        );
    }
}
