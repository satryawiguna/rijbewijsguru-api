<?php

namespace Database\Seeders;

use App\Models\Category;
use App\Models\Exam;
use App\Models\Question;
use App\Models\Answer;
use Illuminate\Database\Seeder;

class TranslationExampleSeeder extends Seeder
{
    /**
     * Run the database seeds.
     *
     * This seeder demonstrates how to use the translation system
     * with various models in the application.
     */
    public function run(): void
    {
        // Example 1: Create a category with translations
        $category = Category::create([
            'name' => 'Traffic Rules',
            'description' => 'Learn about traffic rules and regulations',
            'type' => 'EXAM',
            'icon' => 'traffic-light',
            'color' => '#FF5733',
        ]);

        // Add Dutch translations
        $category->setTranslation('name', 'nl', 'Verkeersregels');
        $category->setTranslation('description', 'nl', 'Leer over verkeersregels en regelgeving');

        $this->command->info("✓ Created category with translations: {$category->name}");

        // Example 2: Create an exam with translations using setTranslations method
        $exam = Exam::create([
            'name' => 'Basic Traffic Theory',
            'description' => 'Test your knowledge of basic traffic theory',
            'category_id' => $category->id,
            'sequence' => 1,
            'passed_minimum_score' => 70,
            'limit_time_duration' => 3600,
        ]);

        // Set multiple translations at once
        $exam->setTranslations([
            'nl' => [
                'name' => 'Basis Verkeerstheorie',
                'description' => 'Test je kennis van de basis verkeerstheorie',
            ],
        ]);

        $this->command->info("✓ Created exam with translations: {$exam->name}");

        // Example 3: Create a question with translations
        $question = Question::create([
            'id' => \Illuminate\Support\Str::uuid(),
            'exam_id' => $exam->id,
            'category_id' => $category->id,
            'question_text' => 'What does a red traffic light mean?',
            'explanation' => 'A red light means you must stop completely before the intersection.',
            'type' => 'MULTIPLE_OPTION',
            'sequence' => 1,
        ]);

        $question->setTranslation('question_text', 'nl', 'Wat betekent een rood verkeerslicht?');
        $question->setTranslation('explanation', 'nl', 'Een rood licht betekent dat je volledig moet stoppen voor het kruispunt.');

        $this->command->info("✓ Created question with translations");

        // Example 4: Create answers with translations
        $answers = [
            [
                'answer_text' => 'Stop completely',
                'answer_text_nl' => 'Volledig stoppen',
                'is_correct' => true,
            ],
            [
                'answer_text' => 'Slow down',
                'answer_text_nl' => 'Vertragen',
                'is_correct' => false,
            ],
            [
                'answer_text' => 'Continue with caution',
                'answer_text_nl' => 'Voorzichtig doorgaan',
                'is_correct' => false,
            ],
            [
                'answer_text' => 'Speed up',
                'answer_text_nl' => 'Versnellen',
                'is_correct' => false,
            ],
        ];

        foreach ($answers as $index => $answerData) {
            $answer = Answer::create([
                'id' => \Illuminate\Support\Str::uuid(),
                'question_id' => $question->id,
                'answer_text' => $answerData['answer_text'],
                'sequence' => $index + 1,
                'is_correct' => $answerData['is_correct'],
            ]);

            $answer->setTranslation('answer_text', 'nl', $answerData['answer_text_nl']);
        }

        $this->command->info("✓ Created 4 answers with translations");

        // Demonstrate retrieval methods
        $this->command->info("\n--- Retrieval Examples ---");

        // Get specific translation
        $dutchName = $category->getTranslation('name', 'nl');
        $this->command->info("Category name in Dutch: {$dutchName}");

        // Get all translations for a field
        $allNames = $category->getTranslations('name');
        $this->command->info("All translations for category name: " . json_encode($allNames));

        // Get all translations for all fields
        $allTranslations = $category->getAllTranslations();
        $this->command->info("All translations: " . json_encode($allTranslations));

        // Check if translation exists
        $hasNlTranslation = $category->hasTranslation('name', 'nl');
        $this->command->info("Category has NL translation: " . ($hasNlTranslation ? 'Yes' : 'No'));

        // Translate model to specific locale
        $translatedCategory = Category::find($category->id)->translate('nl');
        $this->command->info("Translated category name: {$translatedCategory->name}");

        // Query with translation scope
        $categories = Category::whereTranslation('name', 'Verkeer', 'nl')->get();
        $this->command->info("Found {$categories->count()} categories matching 'Verkeer' in Dutch");

        $this->command->info("\n✓ Translation example seeder completed successfully!");
    }
}
