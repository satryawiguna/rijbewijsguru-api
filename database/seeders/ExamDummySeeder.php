<?php

namespace Database\Seeders;

use App\Models\Answer;
use App\Models\Category;
use App\Models\Exam;
use App\Models\Plan;
use App\Models\Question;
use App\Models\StudentAnswer;
use App\Models\StudentExam;
use App\Models\Subscription;
use App\Models\User;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Spatie\Permission\Models\Role;

/**
 * Exam Dummy Data Seeder
 *
 * This seeder creates a complete test dataset for the exam system including:
 * - 6 Categories with different exam types
 * - 20 Exams (4 per category with sequential progression)
 * - 200 Questions (10 per exam)
 * - 800 Answers (4 per question with 1 correct answer)
 * - 1 Active subscription plan
 * - 3 Test users with student roles
 * - Active subscriptions for all users
 * - Sample student exam attempts with realistic progression
 */
class ExamDummySeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Run the database seeds.
     *
     * This seeder creates a comprehensive test dataset:
     * - 6 Categories (Traffic signs, Right of way, Speed & distance, etc.)
     * - 20 Exams (4 per category, sequence 1-4 within each category)
     *   Each exam has a limit_time_duration (25-50 minutes in seconds)
     * - 200 Questions (10 per exam)
     * - 800 Answers (4 per question, 1 correct per question)
     * - 1 Active Plan (Standard Learner - 30 days)
     * - 3 Test users (all with student role)
     * - 3 Active subscriptions (1 per user, valid for 30 days)
     * - Student exam attempts with realistic pass/fail scenarios
     * - Student answers for each exam attempt (comma-separated answer IDs)
     *
     * Exam sequences ensure prerequisite checking:
     * - Must pass sequence 1 before taking sequence 2
     * - Must pass sequence 2 before taking sequence 3, etc.
     * - Sequences are per-category (independent between categories)
     *
     * @return void
     */
    public function run(): void
    {
        // Use transaction for atomicity
        DB::transaction(function () {
            // Disable query logging for performance during bulk operations
            DB::disableQueryLog();

            $this->command->info('Creating exam categories...');
            $categories = $this->createCategories();

            $this->command->info('Creating exams with sequences...');
            $exams = $this->createExams($categories);

            $this->command->info('Creating questions and answers...');
            $this->createQuestionsAndAnswers($exams, $categories);

            $this->command->info('Creating subscription plan...');
            $plan = $this->createPlan();

            $this->command->info('Creating test users...');
            $users = $this->createUsers();

            $this->command->info('Creating active subscriptions...');
            $this->createSubscriptions($users, $plan);

            $this->command->info('Creating student exam attempts and answers...');
            $this->createStudentExamsAndAnswers($users, $exams);

            $this->command->info('Creating special question types...');
            $this->generateSpecialQuestionsExams();

            $this->command->info('✅ Exam dummy data seeding completed successfully!');
        });
    }

    /**
     * Create exam categories
     *
     * Creates 6 categories representing different aspects of driving knowledge:
     * - Traffic signs & traffic rules
     * - Right of way & letting go
     * - Speed & distance
     * - Behavior & traffic insight
     * - Vehicle knowledge, cargo & environment
     * - Legislation & special circumstances
     *
     * @return array The created categories
     */
    private function createCategories(): array
    {
        $categoriesData = [
            [
                'name' => 'Traffic signs & traffic rules',
                'description' => 'Understanding traffic signs, road markings, and traffic regulations',
                'name_nl' => 'Verkeersborden & verkeersregels',
                'description_nl' => 'Verkeersborden, wegmarkeringen en verkeersvoorschriften begrijpen',
                'type' => 'exam',
                'icon' => '🚦',
                'color' => 'red',
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'name' => 'Right of way & letting go',
                'description' => 'Priority rules, yielding, and intersection navigation',
                'name_nl' => 'Voorrang & laten gaan',
                'description_nl' => 'Voorrangsregels, voorrang verlenen en kruispuntnavigatie',
                'type' => 'exam',
                'icon' => '🚗',
                'color' => 'pink',
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'name' => 'Speed & distance',
                'description' => 'Speed limits, following distances, and braking calculations',
                'name_nl' => 'Snelheid & afstand',
                'description_nl' => 'Snelheidslimieten, volgafstanden en remwegberekeningen',
                'type' => 'exam',
                'icon' => '🏁',
                'color' => 'orange',
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'name' => 'Behavior & traffic insight',
                'description' => 'Hazard perception, defensive driving, and traffic psychology',
                'name_nl' => 'Gedrag & verkeersinzicht',
                'description_nl' => 'Gevaarherkenning, defensief rijden en verkeerspsychologie',
                'type' => 'exam',
                'icon' => '🤔',
                'color' => 'yellow',
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'name' => 'Vehicle knowledge, cargo & environment',
                'description' => 'Vehicle maintenance, cargo handling, and environmental awareness',
                'name_nl' => 'Voertuigkennis, lading & milieu',
                'description_nl' => 'Voertuigonderhoud, ladingbehandeling en milieubewustzijn',
                'type' => 'exam',
                'icon' => '🌿',
                'color' => 'green',
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'name' => 'Legislation & special circumstances',
                'description' => 'Traffic laws, insurance requirements, and special driving conditions',
                'name_nl' => 'Wetgeving & bijzondere omstandigheden',
                'description_nl' => 'Verkeerswetten, verzekeringseisen en speciale rijomstandigheden',
                'type' => 'exam',
                'icon' => '🅿️',
                'color' => 'blue',
                'created_at' => now(),
                'updated_at' => now(),
            ]
        ];

        foreach ($categoriesData as $categoryData) {
            // Extract Dutch translations
            $nameNl = $categoryData['name_nl'];
            $descriptionNl = $categoryData['description_nl'];
            unset($categoryData['name_nl'], $categoryData['description_nl']);

            // Create category
            $category = Category::create($categoryData);

            // Add Dutch translations
            $category->setTranslation('name', 'nl', $nameNl);
            $category->setTranslation('description', 'nl', $descriptionNl);
        }

        return Category::all()->toArray();
    }

    /**
     * Create a subscription plan for test users
     *
     * Creates or retrieves the "Standard Learner" plan with:
     * - 15 exam attempts
     * - 30-day validity
     * - €24.99 base price
     *
     * @return Plan The created or existing plan
     */
    private function createPlan(): Plan
    {
        // Check if the Standard Learner plan already exists
        $plan = Plan::where('name', 'Standard Learner')->first();

        if (!$plan) {
            $plan = Plan::create([
                'id' => \Illuminate\Support\Str::uuid(),
                'name' => 'Standard Learner',
                'type' => 'B2C',
                'slot' => 15,
                'duration' => '30 days',
                'base_price' => 24.99,
                'description' => 'Most popular plan for individual learners. 15 exam attempts over 30 days to thoroughly prepare for your driving test.',
                'is_enable' => true,
                'is_built_in' => false,
            ]);
        }

        return $plan;
    }

    /**
     * Create active subscriptions for test users
     *
     * Each test user receives:
     * - A 30-day active subscription
     * - Access to the Standard Learner plan
     * - 15 exam attempts (slots)
     *
     * @param array $users The test users
     * @param Plan $plan The subscription plan
     * @return void
     */
    private function createSubscriptions(array $users, Plan $plan): void
    {
        $subscriptions = [];
        $startDate = now();
        $endDate = now()->addDays(30);

        foreach ($users as $user) {
            $subscriptions[] = [
                'id' => (string) Str::uuid(),
                'user_id' => $user['id'],
                'plan_id' => $plan->id,
                'slot_custom' => null,
                'total_slot' => $plan->slot,
                'start_date' => $startDate,
                'end_date' => $endDate,
                'price' => $plan->base_price,
                'status' => 'ACTIVE',
                'created_at' => now(),
                'updated_at' => now(),
            ];
        }

        Subscription::insert($subscriptions);
    }

    /**
     * Create exams with sequential progression
     *
     * Creates 4 exams per category (20 total) with:
     * - Sequential numbering (1-4) within each category
     * - Time limits ranging from 25-50 minutes
     * - Pass thresholds between 70-85%
     * - Realistic exam titles and descriptions
     *
     * @param array $categories The exam categories
     * @return array The created exams with category relationships
     */
    private function createExams(array $categories): array
    {
        $exams = [];

        // Define exam templates for each category with realistic content and Dutch translations
        $examTemplates = [
            'Traffic signs & traffic rules' => [
                [
                    'name' => 'Basic Traffic Rules',
                    'description' => 'Fundamental traffic rules for new drivers',
                    'name_nl' => 'Basis verkeersregels',
                    'description_nl' => 'Fundamentele verkeersregels voor nieuwe bestuurders',
                    'limit_time_duration' => 1800
                ],
                [
                    'name' => 'Advanced Traffic Rules',
                    'description' => 'Complex traffic scenarios and regulations',
                    'name_nl' => 'Geavanceerde verkeersregels',
                    'description_nl' => 'Complexe verkeersscenario\'s en voorschriften',
                    'limit_time_duration' => 2400
                ],
                [
                    'name' => 'Highway Traffic Rules',
                    'description' => 'Special rules for highway driving',
                    'name_nl' => 'Snelweg verkeersregels',
                    'description_nl' => 'Speciale regels voor snelwegrijden',
                    'limit_time_duration' => 2100
                ],
                [
                    'name' => 'Urban Traffic Rules',
                    'description' => 'Traffic rules in city environments',
                    'name_nl' => 'Stedelijke verkeersregels',
                    'description_nl' => 'Verkeersregels in stedelijke omgevingen',
                    'limit_time_duration' => 1800
                ],
            ],
            'Right of way & letting go' => [
                [
                    'name' => 'Basic Right of Way',
                    'description' => 'Fundamental priority rules and yielding',
                    'name_nl' => 'Basis voorrang',
                    'description_nl' => 'Fundamentele voorrangsregels en voorrang verlenen',
                    'limit_time_duration' => 1500
                ],
                [
                    'name' => 'Intersection Priority',
                    'description' => 'Complex intersection navigation rules',
                    'name_nl' => 'Kruispunt voorrang',
                    'description_nl' => 'Complexe kruispuntnavigatieregels',
                    'limit_time_duration' => 1800
                ],
                [
                    'name' => 'Roundabout Rules',
                    'description' => 'Navigating roundabouts and circular intersections',
                    'name_nl' => 'Rotonde regels',
                    'description_nl' => 'Navigeren door rotondes en cirkelvormige kruispunten',
                    'limit_time_duration' => 1500
                ],
                [
                    'name' => 'Emergency Vehicle Priority',
                    'description' => 'Yielding to emergency and special vehicles',
                    'name_nl' => 'Voorrang hulpdiensten',
                    'description_nl' => 'Voorrang verlenen aan hulpdiensten en speciale voertuigen',
                    'limit_time_duration' => 1800
                ],
            ],
            'Speed & distance' => [
                [
                    'name' => 'Speed Limits & Zones',
                    'description' => 'Understanding various speed limits and zones',
                    'name_nl' => 'Snelheidslimieten & zones',
                    'description_nl' => 'Verschillende snelheidslimieten en zones begrijpen',
                    'limit_time_duration' => 1800
                ],
                [
                    'name' => 'Following Distances',
                    'description' => 'Safe following distances and spacing',
                    'name_nl' => 'Volgafstanden',
                    'description_nl' => 'Veilige volgafstanden en afstand houden',
                    'limit_time_duration' => 2100
                ],
                [
                    'name' => 'Braking Distances',
                    'description' => 'Calculating and understanding braking distances',
                    'name_nl' => 'Remafstanden',
                    'description_nl' => 'Remafstanden berekenen en begrijpen',
                    'limit_time_duration' => 2400
                ],
                [
                    'name' => 'Weather Conditions',
                    'description' => 'Speed and distance in adverse conditions',
                    'name_nl' => 'Weersomstandigheden',
                    'description_nl' => 'Snelheid en afstand bij slechte weersomstandigheden',
                    'limit_time_duration' => 2700
                ],
            ],
            'Behavior & traffic insight' => [
                [
                    'name' => 'Hazard Perception',
                    'description' => 'Identifying and responding to road hazards',
                    'name_nl' => 'Gevaarherkenning',
                    'description_nl' => 'Gevaren op de weg identificeren en erop reageren',
                    'limit_time_duration' => 2100
                ],
                [
                    'name' => 'Defensive Driving',
                    'description' => 'Defensive driving techniques and principles',
                    'name_nl' => 'Defensief rijden',
                    'description_nl' => 'Technieken en principes van defensief rijden',
                    'limit_time_duration' => 2400
                ],
                [
                    'name' => 'Road Rage Prevention',
                    'description' => 'Managing emotions and aggressive drivers',
                    'name_nl' => 'Agressie voorkomen',
                    'description_nl' => 'Emoties beheersen en omgaan met agressieve bestuurders',
                    'limit_time_duration' => 1800
                ],
                [
                    'name' => 'Vulnerable Road Users',
                    'description' => 'Sharing roads with pedestrians and cyclists',
                    'name_nl' => 'Kwetsbare weggebruikers',
                    'description_nl' => 'De weg delen met voetgangers en fietsers',
                    'limit_time_duration' => 2100
                ],
            ],
            'Vehicle knowledge, cargo & environment' => [
                [
                    'name' => 'Vehicle Maintenance',
                    'description' => 'Basic vehicle maintenance and inspections',
                    'name_nl' => 'Voertuigonderhoud',
                    'description_nl' => 'Basis voertuigonderhoud en inspecties',
                    'limit_time_duration' => 2700
                ],
                [
                    'name' => 'Safety Equipment',
                    'description' => 'Required safety equipment and usage',
                    'name_nl' => 'Veiligheidsuitrusting',
                    'description_nl' => 'Vereiste veiligheidsuitrusting en gebruik',
                    'limit_time_duration' => 1800
                ],
                [
                    'name' => 'Cargo & Loading',
                    'description' => 'Safe cargo handling and vehicle loading',
                    'name_nl' => 'Lading & laden',
                    'description_nl' => 'Veilig laden en lading behandelen',
                    'limit_time_duration' => 2100
                ],
                [
                    'name' => 'Environmental Impact',
                    'description' => 'Eco-friendly driving and emission reduction',
                    'name_nl' => 'Milieu-impact',
                    'description_nl' => 'Milieuvriendelijk rijden en emissie verminderen',
                    'limit_time_duration' => 2400
                ],
            ],
            'Legislation & special circumstances' => [
                [
                    'name' => 'Traffic Laws & Penalties',
                    'description' => 'Legal requirements and penalty system',
                    'name_nl' => 'Verkeerswetten & boetes',
                    'description_nl' => 'Wettelijke vereisten en boetesysteem',
                    'limit_time_duration' => 2400
                ],
                [
                    'name' => 'Insurance & Documentation',
                    'description' => 'Required documents and insurance coverage',
                    'name_nl' => 'Verzekering & documentatie',
                    'description_nl' => 'Vereiste documenten en verzekeringsdekking',
                    'limit_time_duration' => 1800
                ],
                [
                    'name' => 'Special Driving Conditions',
                    'description' => 'Night driving, tunnels, and special zones',
                    'name_nl' => 'Bijzondere rijomstandigheden',
                    'description_nl' => 'Nachtrijden, tunnels en speciale zones',
                    'limit_time_duration' => 2100
                ],
                [
                    'name' => 'International Driving',
                    'description' => 'Cross-border driving and international rules',
                    'name_nl' => 'Internationaal rijden',
                    'description_nl' => 'Grensoverschrijdend rijden en internationale regels',
                    'limit_time_duration' => 2700
                ],
            ],
        ];

        // Create exams for each category with sequential numbering
        $categorySequence = 1;
        foreach ($categories as $category) {
            $categoryName = $category['name'];

            if (isset($examTemplates[$categoryName])) {
                foreach ($examTemplates[$categoryName] as $examData) {
                    // Extract Dutch translations
                    $nameNl = $examData['name_nl'];
                    $descriptionNl = $examData['description_nl'];

                    // Create exam
                    $exam = Exam::create([
                        'source_type' => 'BUILT_IN',
                        'source_id' => null,
                        'name' => $examData['name'],
                        'description' => $examData['description'],
                        'image_url' => 'https://picsum.photos/seed/' . Str::slug($examData['name']) . '/800/600',
                        'sequence' => $categorySequence++,
                        'passed_minimum_score' => rand(70, 85),
                        'category_id' => $category['id'],
                        'limit_time_duration' => $examData['limit_time_duration'],
                        'published' => true,
                    ]);

                    // Add Dutch translations
                    $exam->setTranslation('name', 'nl', $nameNl);
                    $exam->setTranslation('description', 'nl', $descriptionNl);

                    $exams[] = $exam->toArray();
                }
            }
        }

        return Exam::with('category')->get()->toArray();
    }

    /**
     * Create questions and answers for each exam
     *
     * For each exam, creates:
     * - 10 questions with sequential numbering
     * - Mixed question types (MULTIPLE_OPTION, MULTIPLE_SELECT)
     * - Optional images for visual questions
     * - Category-specific question content
     *
     * Then creates 4 answers per question with exactly 1 correct answer
     *
     * @param array $exams The created exams
     * @param array $categories The exam categories
     * @return void
     */
    private function createQuestionsAndAnswers(array $exams, array $categories): void
    {
        $questionTypes = ['MULTIPLE_OPTION', 'MULTIPLE_SELECT'];

        foreach ($exams as $exam) {
            $questions = [];
            $questionData = [];

            // Create 10 questions per exam
            for ($i = 1; $i <= 10; $i++) {
                $questionId = (string) Str::uuid();
                
                $questionText = $this->generateQuestionText($exam['category']['name'], $i);
                $questionTextNl = $this->generateQuestionTextNl($exam['category']['name'], $i);
                $explanation = $this->generateQuestionExplanation($exam['category']['name'], $i);
                $explanationNl = $this->generateQuestionExplanationNl($exam['category']['name'], $i);

                $question = Question::create([
                    'id' => $questionId,
                    'source_type' => 'BUILT_IN',
                    'source_id' => null,
                    'exam_id' => $exam['id'],
                    'question_text' => $questionText,
                    'explanation' => $explanation,
                    'type' => $questionTypes[array_rand($questionTypes)],
                    'category_id' => $exam['category_id'],
                    'image_url' => rand(0, 1) ? 'https://picsum.photos/seed/q' . $questionId . '/600/400' : null,
                    'video_url' => null,
                    'sequence' => $i,
                ]);

                // Add Dutch translations
                $question->setTranslation('question_text', 'nl', $questionTextNl);
                $question->setTranslation('explanation', 'nl', $explanationNl);

                $questionData[] = $questionId;
            }

            // Create 4 answers for each question (1 correct, 3 incorrect)
            $this->createAnswersForQuestions($questionData);
        }
    }

    /**
     * Create 4 answers for each question
     *
     * Each question gets exactly:
     * - 4 answer options with sequential numbering
     * - 1 randomly selected correct answer
     * - 3 incorrect answers
     * - JSON formatted answer content
     *
     * @param array $questionIds The question UUIDs to create answers for
     * @return void
     */
    private function createAnswersForQuestions(array $questionIds): void
    {
        foreach ($questionIds as $questionId) {
            $correctAnswerIndex = rand(0, 3); // Randomly select which answer is correct

            for ($i = 0; $i < 4; $i++) {
                $answerText = $this->generateAnswerText($i + 1);
                $answerTextNl = $this->generateAnswerTextNl($i + 1);

                $answer = Answer::create([
                    'id' => (string) Str::uuid(),
                    'question_id' => $questionId,
                    'answer_text' => json_encode([
                        'text' => $answerText,
                        'image_url' => null,
                        'video_url' => null,
                        'x' => null,
                        'y' => null,
                        'drop_zone' => null,
                        'is_dragable' => false
                    ]),
                    'sequence' => $i + 1,
                    'is_correct' => $i === $correctAnswerIndex,
                ]);

                // Add Dutch translation
                $answer->setTranslation('answer_text', 'nl', json_encode([
                    'text' => $answerTextNl,
                    'image_url' => null,
                    'video_url' => null,
                    'x' => null,
                    'y' => null,
                    'drop_zone' => null,
                    'is_dragable' => false
                ]));
            }
        }
    }

    /**
     * Create test users with student roles
     *
     * Creates 3 test users:
     * - student1@mailto.plus
     * - student2@mailto.plus
     * - student3@mailto.plus
     *
     * All users have:
     * - Default password: 'password123'
     * - Verified email addresses
     * - Student role assigned
     * - Active status
     *
     * @return array The created user records
     */
    private function createUsers(): array
    {
        // Ensure the student role exists
        $studentRole = Role::firstOrCreate(['name' => 'student']);

        $users = [
            [
                'id' => (string) Str::uuid(),
                'email' => 'student1@mailto.plus',
                'password' => Hash::make('password123'),
                'is_enable' => true,
                'email_verified_at' => now(),
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'id' => (string) Str::uuid(),
                'email' => 'student2@mailto.plus',
                'password' => Hash::make('password123'),
                'is_enable' => true,
                'email_verified_at' => now(),
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'id' => (string) Str::uuid(),
                'email' => 'student3@mailto.plus',
                'password' => Hash::make('password123'),
                'is_enable' => true,
                'email_verified_at' => now(),
                'created_at' => now(),
                'updated_at' => now(),
            ],
        ];

        // Insert users in bulk
        User::insert($users);

        // Retrieve the created users and assign roles
        $createdUsers = User::whereIn('email', [
            'student1@mailto.plus',
            'student2@mailto.plus',
            'student3@mailto.plus'
        ])->get();

        // Assign student role to all users
        foreach ($createdUsers as $user) {
            $user->assignRole($studentRole);
        }

        return $createdUsers->toArray();
    }

    /**
     * Create student exam attempts with realistic progression
     *
     * Creates realistic exam progression scenarios:
     * - student1@mailto.plus: Has passed sequences 1 and 2 in Traffic Rules (can start sequence 3)
     * - student2@mailto.plus: Has passed sequence 1 in Right of way (can start sequence 2)
     * - student3@mailto.plus: No completed exams (can only start sequence 1 exams)
     *
     * Also adds random exam attempts for variety, simulating real usage patterns.
     *
     * @param array $users The test users
     * @param array $exams The available exams
     * @return void
     */
    private function createStudentExamsAndAnswers(array $users, array $exams): void
    {
        // Group exams by category for organized progression testing
        $trafficRulesExams = array_filter($exams, fn($e) => $e['category']['name'] === 'Traffic signs & traffic rules');
        $roadSignsExams = array_filter($exams, fn($e) => $e['category']['name'] === 'Right of way & letting go');
        $vehicleSafetyExams = array_filter($exams, fn($e) => $e['category']['name'] === 'Speed & distance');

        // Sort exams by sequence to ensure proper progression
        usort($trafficRulesExams, fn($a, $b) => $a['sequence'] <=> $b['sequence']);
        usort($roadSignsExams, fn($a, $b) => $a['sequence'] <=> $b['sequence']);
        usort($vehicleSafetyExams, fn($a, $b) => $a['sequence'] <=> $b['sequence']);

        // Create progressive exam histories for each test user

        // Student 1: Advanced progression in Traffic Rules category
        if (isset($users[0])) {
            $this->createCompletedExam($users[0], $trafficRulesExams[0], true);  // Sequence 1 - PASSED
            $this->createCompletedExam($users[0], $trafficRulesExams[1], true);  // Sequence 2 - PASSED
            // Student can now access sequence 3 in Traffic Rules
        }

        // Student 2: Basic progression in Right of way category
        if (isset($users[1])) {
            $this->createCompletedExam($users[1], $roadSignsExams[0], true);     // Sequence 1 - PASSED
            // Student can now access sequence 2 in Right of way
        }

        // Student 3: No progression - fresh starter
        // (no exam history created - can only access sequence 1 exams)

        // Add random exam attempts for realistic variety
        foreach ($users as $userIndex => $user) {
            $randomAttempts = rand(2, 4); // 2-4 random exam attempts per user
            $randomExamIndexes = array_rand($exams, min($randomAttempts, count($exams)));

            // Ensure array format for single selections
            if (!is_array($randomExamIndexes)) {
                $randomExamIndexes = [$randomExamIndexes];
            }

            foreach ($randomExamIndexes as $examIndex) {
                $exam = $exams[$examIndex];
                $isPassed = rand(0, 10) > 3; // 70% pass rate for random attempts
                $this->createCompletedExam($user, $exam, $isPassed);
            }
        }
    }

    /**
     * Create a single completed student exam with realistic data
     *
     * Creates a student exam attempt with:
     * - Realistic timing (15-45 minutes)
     * - Score calculation based on pass/fail status
     * - Proper status assignment (PASSED/FAILED)
     * - Historical timestamp (1-30 days ago)
     * - Associated student answers
     *
     * @param array $user The user who took the exam
     * @param array $exam The exam that was taken
     * @param bool $isPassed Whether the exam was passed
     * @return void
     */
    private function createCompletedExam(array $user, array $exam, bool $isPassed): void
    {
        $studentExamId = (string) Str::uuid();
        $status = $isPassed ? 'PASSED' : 'FAILED';

        // Generate realistic exam timing (historical data)
        $takenStartDate = now()->subDays(rand(1, 30));
        $takenEndDate = $takenStartDate->copy()->addMinutes(rand(15, 45));
        $durationInSeconds = $takenStartDate->diffInSeconds($takenEndDate);

        // Calculate realistic scores based on pass/fail status
        $questions = Question::where('exam_id', $exam['id'])->get();
        $totalQuestions = $questions->count();

        if ($isPassed) {
            // Passing scores: 80-95% correct
            $correctAnswerCount = ceil($totalQuestions * (rand(80, 95) / 100));
        } else {
            // Failing scores: 30-69% correct
            $correctAnswerCount = floor($totalQuestions * (rand(30, 69) / 100));
        }

        $incorrectAnswerCount = $totalQuestions - $correctAnswerCount;
        $score = $totalQuestions > 0 ? round(($correctAnswerCount / $totalQuestions) * 100, 2) : 0;

        // Create the student exam record
        StudentExam::create([
            'id' => $studentExamId,
            'user_id' => $user['id'],
            'exam_id' => $exam['id'],
            'taken_start_date' => $takenStartDate,
            'taken_end_date' => $takenEndDate,
            'taken_time_duration' => $durationInSeconds,
            'correct_answer_count' => $correctAnswerCount,
            'incorrect_answer_count' => $incorrectAnswerCount,
            'score' => $score,
            'status' => $status,
        ]);

        // Create student answers for this exam attempt
        $this->createStudentAnswers($studentExamId, $exam['id'], $isPassed);
    }

    /**
     * Create student answers for a completed exam
     *
     * Generates realistic answer patterns:
     * - Stores comma-separated answer IDs in text field
     * - Ensures enough correct answers for pass/fail status
     * - Adds some randomness for realistic variation
     * - Links answers to questions through student_exam_id
     *
     * @param string $studentExamId The student exam UUID
     * @param int $examId The exam ID
     * @param bool $isPassed Whether this should be a passing attempt
     * @return void
     */
    private function createStudentAnswers(string $studentExamId, int $examId, bool $isPassed): void
    {
        // Get all questions for this exam
        $questions = Question::where('exam_id', $examId)->get();
        $studentAnswers = [];

        // Calculate target correct answers based on pass/fail requirement
        $targetCorrectAnswers = $isPassed ? ceil($questions->count() * 0.8) : rand(0, floor($questions->count() * 0.5));
        $correctAnswersGiven = 0;

        foreach ($questions as $question) {
            // Get all possible answers for this question
            $answers = Answer::where('question_id', $question->id)->get();
            $selectedAnswerIds = [];
            $isCorrect = false;

            // Determine if this answer should be correct based on target
            if ($correctAnswersGiven < $targetCorrectAnswers) {
                // Select the correct answer
                $correctAnswer = $answers->where('is_correct', true)->first();
                if ($correctAnswer) {
                    $selectedAnswerIds[] = $correctAnswer->id;
                    $isCorrect = true;
                    $correctAnswersGiven++;
                }
            } elseif ($correctAnswersGiven >= $targetCorrectAnswers && rand(0, 10) < 2) {
                // 20% chance of additional correct answers for realism
                $correctAnswer = $answers->where('is_correct', true)->first();
                if ($correctAnswer) {
                    $selectedAnswerIds[] = $correctAnswer->id;
                    $isCorrect = true;
                }
            } else {
                // Select a wrong answer
                $wrongAnswers = $answers->where('is_correct', false);
                if ($wrongAnswers->isNotEmpty()) {
                    $selectedAnswer = $wrongAnswers->random();
                    $selectedAnswerIds[] = $selectedAnswer->id;
                    $isCorrect = false;
                }
            }

            // Store the student's answer
            $studentAnswers[] = [
                'id' => (string) Str::uuid(),
                'student_exam_id' => $studentExamId,
                'question_id' => $question->id,
                'answer_text' => !empty($selectedAnswerIds) ? implode(',', $selectedAnswerIds) : null,
                'result' => $isCorrect,
                'created_at' => now(),
            ];
        }

        // Insert all student answers in bulk
        StudentAnswer::insert($studentAnswers);
    }

    /**
     * Generate realistic question text based on exam category
     *
     * Provides category-specific questions to make the test data more realistic:
     * - Traffic signs & rules: Speed limits, signals, road markings
     * - Right of way: Priority rules, yielding, intersections
     * - Speed & distance: Following distances, braking, safety
     *
     * @param string $categoryName The exam category name
     * @param int $number The question number within the exam
     * @return string The generated question text
     */
    private function generateQuestionText(string $categoryName, int $number): string
    {
        $questions = [
            'Traffic signs & traffic rules' => [
                'What is the speed limit in residential areas?',
                'When should you use your turn signal?',
                'What does a solid white line on the road mean?',
                'Who has the right of way at a four-way stop?',
                'When is it legal to pass another vehicle?',
                'What should you do when approaching a school zone?',
                'How far should you maintain from the vehicle in front?',
                'What is the purpose of the two-second rule?',
                'When must you yield to pedestrians?',
                'What does a broken yellow line indicate?',
            ],
            'Right of way & letting go' => [
                'Who has priority at an uncontrolled intersection?',
                'When must you yield to oncoming traffic?',
                'What is the correct procedure at a roundabout?',
                'Who has right of way when merging onto a highway?',
                'When should you yield to pedestrians at crosswalks?',
                'What is the priority rule for left turns?',
                'Who goes first at a four-way stop with simultaneous arrival?',
                'When must you give way to emergency vehicles?',
                'What is the yielding rule for cyclists?',
                'How do you navigate a traffic circle safely?',
            ],
            'Speed & distance' => [
                'What is the minimum following distance on dry roads?',
                'How does weather affect braking distance?',
                'What is the speed limit on highways?',
                'When should you reduce your following distance?',
                'How do you calculate safe following distance?',
                'What factors affect stopping distance?',
                'When is it safe to increase speed?',
                'How do you adjust speed for road conditions?',
                'What is the three-second rule?',
                'When should you use hazard lights?',
            ],
            'Behavior & traffic insight' => [
                'How do you handle aggressive drivers?',
                'What is defensive driving?',
                'How do you spot potential hazards?',
                'When should you be extra cautious?',
                'How do you handle road rage situations?',
                'What are the signs of driver fatigue?',
                'How do you share the road with cyclists?',
                'When should you avoid driving?',
                'How do you handle emergency situations?',
                'What is situational awareness?',
            ],
            'Vehicle knowledge, cargo & environment' => [
                'How often should you check tire pressure?',
                'What safety equipment is required?',
                'How should you secure cargo?',
                'When should you perform vehicle maintenance?',
                'What are the signs of brake problems?',
                'How do you reduce fuel consumption?',
                'When should you replace windshield wipers?',
                'What is proper mirror adjustment?',
                'How do you handle vehicle emergencies?',
                'What are eco-friendly driving practices?',
            ],
            'Legislation & special circumstances' => [
                'What documents must you carry while driving?',
                'When is insurance coverage required?',
                'What are the penalties for speeding?',
                'How do you handle a traffic accident?',
                'When can your license be suspended?',
                'What are the rules for night driving?',
                'How do you drive in construction zones?',
                'What are the laws regarding mobile phones?',
                'When are winter tires required?',
                'What are the rules for international driving?',
            ],
        ];

        $categoryQuestions = $questions[$categoryName] ?? [
            "Sample question $number for $categoryName?",
        ];

        // Cycle through questions if we need more than available
        $index = ($number - 1) % count($categoryQuestions);
        return $categoryQuestions[$index];
    }

    /**
     * Generate explanations for questions based on category
     *
     * @param string $categoryName The category name
     * @param int $number The question number
     * @return string The generated explanation
     */
    private function generateQuestionExplanation(string $categoryName, int $number): string
    {
        $explanations = [
            'Traffic signs & traffic rules' => [
                'In residential areas, the speed limit is typically 30-50 km/h depending on local regulations. This lower speed allows drivers to react quickly to pedestrians, especially children, and parked cars.',
                'Turn signals should be activated at least 100 feet (30 meters) before making a turn or lane change. This gives other drivers adequate warning of your intentions and helps prevent accidents.',
                'A solid white line indicates that lane changes are prohibited. It is used to separate traffic lanes where changing lanes would be dangerous, such as near intersections or on curved roads.',
                'At a four-way stop, the vehicle that arrives first has the right of way. If two vehicles arrive simultaneously, the vehicle on the right has priority.',
                'Passing is legal only when there is a broken yellow line on your side, visibility is good, and you can complete the maneuver safely without exceeding the speed limit.',
                'When approaching a school zone, reduce your speed to the posted limit (usually 20-30 km/h during school hours) and watch carefully for children crossing the street.',
                'The recommended following distance is at least 2-3 seconds in good conditions. This can be measured by picking a fixed point and counting the seconds between when the car ahead passes it and when you do.',
                'The two-second rule helps maintain a safe following distance. It gives you enough time to react and brake safely if the vehicle ahead suddenly stops.',
                'You must yield to pedestrians in marked crosswalks, at intersections, and when they are crossing your path with a walk signal.',
                'A broken yellow line indicates that passing is allowed when it is safe to do so, with clear visibility and no oncoming traffic.',
            ],
            'Right of way & letting go' => [
                'At an uncontrolled intersection, yield to vehicles already in the intersection and to vehicles approaching from your right.',
                'You must yield to oncoming traffic when making a left turn, when merging onto a highway, and when the oncoming traffic has the right of way.',
                'When entering a roundabout, yield to traffic already in the circle. Signal your exit and maintain a steady speed while inside the roundabout.',
                'When merging onto a highway, traffic already on the highway has the right of way. You must adjust your speed to merge safely into a gap in traffic.',
                'Always yield to pedestrians at marked crosswalks, whether or not there is a signal. Pedestrians have the absolute right of way in these areas.',
                'When making a left turn at an intersection, you must yield to oncoming traffic and to pedestrians crossing your path.',
                'When two vehicles arrive simultaneously at a four-way stop, the vehicle on the right has priority. If directly opposite, the vehicle going straight has priority over the turning vehicle.',
                'You must immediately pull over to the right and stop when an emergency vehicle approaches with lights and sirens. Clear a path for the emergency vehicle to pass.',
                'Cyclists have the same rights as vehicles on the road. Give them at least 1 meter of clearance when passing and yield to them in bike lanes.',
                'Enter the traffic circle only when there is a safe gap. Stay in your lane, signal before exiting, and yield to pedestrians in crosswalks at exits.',
            ],
            'Speed & distance' => [
                'The minimum safe following distance is at least 2-3 seconds on dry roads. This increases to 4-5 seconds in rain and even more in snow or ice.',
                'Wet, icy, or snowy conditions significantly increase braking distance. On wet roads, braking distance can double, and on ice it can increase by 10 times or more.',
                'Highway speed limits vary by country and region, typically ranging from 100-130 km/h. Always observe posted limits and adjust for traffic and weather conditions.',
                'Increase your following distance in poor weather, heavy traffic, when being tailgated, or when carrying a heavy load. This provides more reaction time.',
                'Choose a fixed point ahead, and when the vehicle in front passes it, count the seconds until you reach the same point. This should be at least 2-3 seconds.',
                'Stopping distance is affected by speed, road conditions, vehicle weight, brake condition, tire condition, and driver reaction time. Higher speeds exponentially increase stopping distance.',
                'Increase speed only when road conditions are good, visibility is clear, traffic is light, and you are well within posted speed limits.',
                'Reduce speed in rain, fog, snow, at night, in construction zones, and in residential areas. Match your speed to conditions, not just the posted limit.',
                'The three-second rule is a method to ensure safe following distance. Pick a landmark and count how long it takes to reach it after the car ahead passes it.',
                'Use hazard lights when your vehicle is disabled, during emergency stops, or when driving significantly slower than traffic flow. Laws vary by jurisdiction.',
            ],
            'Behavior & traffic insight' => [
                'Stay calm, avoid eye contact, do not respond to provocation, and create space between your vehicle and the aggressive driver. Consider calling police if the behavior is threatening.',
                'Defensive driving means anticipating potential hazards, maintaining safe distances, being aware of other drivers, and always having an escape route planned.',
                'Look for erratic driving, brake lights ahead, pedestrians near the road, animals, road debris, weather changes, and vehicles in blind spots.',
                'Be extra cautious in school zones, residential areas, during rush hour, in poor weather, at night, and when you see emergency vehicles.',
                'Do not engage or make eye contact. Remain calm, avoid aggressive gestures, and remove yourself from the situation by changing lanes or pulling over safely.',
                'Signs include frequent yawning, heavy eyelids, drifting from your lane, missing exits, inability to remember the last few miles, and difficulty focusing.',
                'Give cyclists space (at least 1 meter), check blind spots before turning or changing lanes, be patient, and expect sudden movements or stops.',
                'Avoid driving when extremely tired, under influence of alcohol or drugs, emotionally distressed, or when taking medications that cause drowsiness.',
                'Stay calm, maintain control, pull over safely if possible, use hazard lights, call for help if needed, and follow proper accident procedures.',
                'Situational awareness means constantly scanning your environment, checking mirrors, anticipating actions of other road users, and staying focused on driving.',
            ],
            'Vehicle knowledge, cargo & environment' => [
                'Check tire pressure at least once a month and before long trips. Proper tire pressure improves fuel efficiency, tire life, and vehicle handling.',
                'Required safety equipment includes: spare tire or repair kit, warning triangle, first aid kit, fire extinguisher (in some regions), reflective vest, and functioning lights.',
                'Secure cargo using proper tie-downs or nets, distribute weight evenly, do not overload, and ensure nothing blocks your view or could become a projectile.',
                'Follow the manufacturer\'s maintenance schedule for oil changes, tire rotations, brake inspections, and fluid checks. Regular maintenance prevents breakdowns and extends vehicle life.',
                'Warning signs include squealing or grinding noises, soft brake pedal, vehicle pulling to one side, or increased stopping distance. Have brakes inspected immediately.',
                'Reduce fuel consumption by maintaining steady speeds, avoiding rapid acceleration, keeping tires properly inflated, removing excess weight, and combining trips.',
                'Replace wipers when they leave streaks, skip areas, or make noise. Typically this is every 6-12 months, as worn wipers reduce visibility and safety.',
                'Adjust mirrors so you can see behind and to the sides with minimal head movement. Side mirrors should show a small portion of your vehicle and maximize the view of adjacent lanes.',
                'For breakdowns, pull over safely, turn on hazard lights, set up warning triangle, stay with vehicle if safe, and call for assistance. For fires, evacuate immediately.',
                'Eco-friendly practices include: maintaining steady speeds, avoiding idling, regular maintenance, proper tire pressure, removing unnecessary weight, and combining trips.',
            ],
            'Legislation & special circumstances' => [
                'You must carry a valid driver\'s license, vehicle registration, and proof of insurance. In some regions, you may also need to carry an ID card.',
                'Insurance coverage is required before operating a vehicle on public roads. Minimum coverage typically includes third-party liability. Additional coverage is recommended.',
                'Speeding penalties typically include fines (increasing with speed excess), points on license, license suspension for severe violations, and potential criminal charges for extreme speeding.',
                'Stop immediately if safe, check for injuries, call emergency services if needed, exchange information with other parties, document the scene, and notify your insurance company.',
                'Licenses can be suspended for accumulating too many points, DUI/DWI offenses, reckless driving, leaving accident scenes, or failing to pay traffic fines.',
                'At night, use low beams in populated areas and high beams on dark roads when no oncoming traffic is present. Reduce speed and increase following distance due to reduced visibility.',
                'In construction zones, reduce speed to posted limits, stay alert for workers and equipment, follow detour signs, and be prepared for sudden stops or lane changes.',
                'Using handheld mobile phones while driving is illegal in most jurisdictions. Hands-free devices may be permitted, but any distraction can be dangerous.',
                'Winter tire requirements vary by region. In areas with snow and ice, winter tires are often mandatory during specific months or when conditions dictate.',
                'International driving typically requires your national license and an International Driving Permit (IDP). Research destination country requirements before traveling.',
            ],
        ];

        $categoryExplanations = $explanations[$categoryName] ?? [
            "This is a detailed explanation for question $number in the $categoryName category. It provides context and reasoning for the correct answer.",
        ];

        // Cycle through explanations if we need more than available
        $index = ($number - 1) % count($categoryExplanations);
        return $categoryExplanations[$index];
    }

    /**
     * Generate realistic answer options
     *
     */
    private function generateAnswerText(int $optionNumber): string
    {
        $answerSets = [
            1 => [
                '30 km/h', 'Always before turning', 'No crossing allowed',
                'The first to arrive', 'On straight roads with clear visibility',
                '2 seconds minimum', 'Immediately stop', 'Check mirrors first'
            ],
            2 => [
                '50 km/h', 'Only when changing lanes', 'Lane separation',
                'Vehicles on the right', 'Never in school zones',
                '3 seconds minimum', 'Signal and pull over', 'Check blind spots'
            ],
            3 => [
                '70 km/h', 'When leaving a parking space', 'You can cross it',
                'The larger vehicle', 'Only on highways',
                '4 seconds minimum', 'Continue driving', 'Adjust speed gradually'
            ],
            4 => [
                '100 km/h', 'Only on highways', 'Lane boundary marker',
                'Whoever arrives second', 'When the road is empty',
                '5 seconds minimum', 'Flash headlights', 'Maintain current speed'
            ],
        ];

        $options = $answerSets[$optionNumber] ?? ['Default answer ' . $optionNumber];
        return $options[array_rand($options)];
    }

    /**
     * Generate special question types for testing advanced features
     *
     * Creates sample questions with special interaction types:
     * - DRAG_AND_DROP: Questions where users drag elements to drop zones
     * - INPUT: Questions requiring text input answers
     * - MULTIPLE_OPTION with image answers: Visual choice questions
     *
     * These provide examples for testing different question formats beyond
     * standard multiple choice questions.
     *
     * @return void
     */
    private function generateSpecialQuestionsExams(): void
    {
        // Get all exams with their categories
        $exams = Exam::with('category')->get();

        foreach ($exams as $exam) {
            // Get category_id from exam or its relationship
            $categoryId = $exam->category_id ?? ($exam->category ? $exam->category->id : null);

            // Create a drag-and-drop question for each exam
            $dragDropQuestionId = (string) Str::uuid();
            Question::create([
                'id' => $dragDropQuestionId,
                'source_type' => 'BUILT_IN',
                'source_id' => null,
                'exam_id' => $exam->id,
                'question_text' => "Drag the correct vehicles to their designated areas",
                'type' => 'DRAG_AND_DROP',
                'category_id' => $categoryId,
                'image_url' => 'https://picsum.photos/seed/dragdrop' . $exam->id . '/600/400',
                'video_url' => null,
                'sequence' => 99,
                'created_at' => now(),
                'updated_at' => now(),
            ]);

            // Create draggable answer elements for the drag-and-drop question
            $dragDropAnswers = [
                ['x' => '10', 'y' => '20', 'drop_zone' => 'car_zone', 'is_dragable' => true],
                ['x' => '50', 'y' => '30', 'drop_zone' => 'bike_zone', 'is_dragable' => true],
                ['x' => '90', 'y' => '40', 'drop_zone' => 'truck_zone', 'is_dragable' => true],
            ];

            foreach ($dragDropAnswers as $index => $answerData) {
                Answer::create([
                    'id' => (string) Str::uuid(),
                    'question_id' => $dragDropQuestionId,
                    'answer_text' => json_encode([
                        'text' => '',
                        'image_url' => null,
                        'video_url' => null,
                        'x' => $answerData['x'],
                        'y' => $answerData['y'],
                        'drop_zone' => $answerData['drop_zone'],
                        'is_dragable' => $answerData['is_dragable']
                    ]),
                    'sequence' => $index + 1,
                    'is_correct' => $index === 1, // Second answer is correct
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
            }

            // Create a text input question for each exam
            $inputQuestionId = (string) Str::uuid();
            Question::create([
                'id' => $inputQuestionId,
                'source_type' => 'BUILT_IN',
                'source_id' => null,
                'exam_id' => $exam->id,
                'question_text' => "What is the maximum speed limit in urban areas? (Enter number only)",
                'type' => 'INPUT',
                'category_id' => $categoryId,
                'image_url' => 'https://picsum.photos/seed/inputquestion' . $exam->id . '/600/400',
                'video_url' => null,
                'sequence' => 100,
                'created_at' => now(),
                'updated_at' => now(),
            ]);

            // Create the correct answer for the input question
            Answer::create([
                'id' => (string) Str::uuid(),
                'question_id' => $inputQuestionId,
                'answer_text' => json_encode([
                    'text' => '50',
                    'image_url' => null,
                    'video_url' => null,
                    'x' => null,
                    'y' => null,
                    'drop_zone' => null,
                    'is_dragable' => null
                ]),
                'sequence' => 1,
                'is_correct' => true,
                'created_at' => now(),
                'updated_at' => now(),
            ]);

            // Create a multiple option question with image-based answers
            $imageChoiceQuestionId = (string) Str::uuid();
            Question::create([
                'id' => $imageChoiceQuestionId,
                'source_type' => 'BUILT_IN',
                'source_id' => null,
                'exam_id' => $exam->id,
                'question_text' => "Which traffic sign indicates a mandatory stop?",
                'type' => 'MULTIPLE_OPTION',
                'category_id' => $categoryId,
                'image_url' => null,
                'video_url' => null,
                'sequence' => 101,
                'created_at' => now(),
                'updated_at' => now(),
            ]);

            // Create image-based answer options
            $imageAnswers = [
                ['text' => 'Stop Sign', 'image' => 'stopsign', 'is_correct' => true],
                ['text' => 'Yield Sign', 'image' => 'yieldsign', 'is_correct' => false],
                ['text' => 'No Entry Sign', 'image' => 'noentrysign', 'is_correct' => false],
                ['text' => 'Speed Limit Sign', 'image' => 'speedlimit', 'is_correct' => false],
            ];

            foreach ($imageAnswers as $index => $answerData) {
                Answer::create([
                    'id' => (string) Str::uuid(),
                    'question_id' => $imageChoiceQuestionId,
                    'answer_text' => json_encode([
                        'text' => $answerData['text'],
                        'image_url' => 'https://picsum.photos/seed/' . $answerData['image'] . $exam->id . '/200/200',
                        'video_url' => null,
                        'x' => null,
                        'y' => null,
                        'drop_zone' => null,
                        'is_dragable' => false
                    ]),
                    'sequence' => $index + 1,
                    'is_correct' => $answerData['is_correct'],
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
            }

            // Create another image-based multiple option question
            $imageChoiceQuestionId2 = (string) Str::uuid();
            Question::create([
                'id' => $imageChoiceQuestionId2,
                'source_type' => 'BUILT_IN',
                'source_id' => null,
                'exam_id' => $exam->id,
                'question_text' => "Which vehicle type is allowed in this lane?",
                'type' => 'MULTIPLE_OPTION',
                'category_id' => $categoryId,
                'image_url' => 'https://picsum.photos/seed/lanesign' . $exam->id . '/600/400',
                'video_url' => null,
                'sequence' => 102,
                'created_at' => now(),
                'updated_at' => now(),
            ]);

            // Create image-based answer options for vehicle types
            $vehicleAnswers = [
                ['text' => 'Passenger Car', 'image' => 'car', 'is_correct' => false],
                ['text' => 'Bus', 'image' => 'bus', 'is_correct' => true],
                ['text' => 'Motorcycle', 'image' => 'motorcycle', 'is_correct' => false],
                ['text' => 'Bicycle', 'image' => 'bicycle', 'is_correct' => false],
            ];

            foreach ($vehicleAnswers as $index => $answerData) {
                Answer::create([
                    'id' => (string) Str::uuid(),
                    'question_id' => $imageChoiceQuestionId2,
                    'answer_text' => json_encode([
                        'text' => $answerData['text'],
                        'image_url' => 'https://picsum.photos/seed/' . $answerData['image'] . $exam->id . '/200/200',
                        'video_url' => null,
                        'x' => null,
                        'y' => null,
                        'drop_zone' => null,
                        'is_dragable' => false
                    ]),
                    'sequence' => $index + 1,
                    'is_correct' => $answerData['is_correct'],
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
            }
        }
    }

    /**
     * Generate Dutch translation for question text
     *
     * @param string $categoryName The category name
     * @param int $number The question number
     * @return string The Dutch question text
     */
    private function generateQuestionTextNl(string $categoryName, int $number): string
    {
        $questions = [
            'Traffic signs & traffic rules' => [
                'Wat is de snelheidslimiet in woonwijken?',
                'Wanneer moet je je richtingaanwijzer gebruiken?',
                'Wat betekent een doorgetrokken witte streep op de weg?',
                'Wie heeft voorrang bij een kruising met vier stopborden?',
                'Wanneer is het legaal om een ander voertuig in te halen?',
                'Wat moet je doen bij het naderen van een schoolzone?',
                'Welke afstand moet je bewaren tot het voertuig voor je?',
                'Wat is het doel van de twee-secondenregel?',
                'Wanneer moet je voorrang geven aan voetgangers?',
                'Wat geeft een onderbroken gele lijn aan?',
            ],
            'Right of way & letting go' => [
                'Wie heeft voorrang bij een ongeregeld kruispunt?',
                'Wanneer moet je voorrang verlenen aan tegemoetkomend verkeer?',
                'Wat is de juiste procedure bij een rotonde?',
                'Wie heeft voorrang bij het invoegen op een snelweg?',
                'Wanneer moet je voorrang verlenen aan voetgangers bij zebrapaden?',
                'Wat is de voorrangsregel voor linksaf slaan?',
                'Wie gaat eerst bij een kruising met vier stopborden met gelijktijdige aankomst?',
                'Wanneer moet je voorrang verlenen aan hulpdiensten?',
                'Wat is de voorrangsregel voor fietsers?',
                'Hoe navigeer je veilig door een verkeersplein?',
            ],
            'Speed & distance' => [
                'Wat is de minimale volgafstand op droge wegen?',
                'Hoe beïnvloedt het weer de remafstand?',
                'Wat is de snelheidslimiet op snelwegen?',
                'Wanneer moet je je volgafstand vergroten?',
                'Hoe bereken je een veilige volgafstand?',
                'Welke factoren beïnvloeden de stopafstand?',
                'Wanneer is het veilig om de snelheid te verhogen?',
                'Hoe pas je de snelheid aan voor wegomstandigheden?',
                'Wat is de drie-secondenregel?',
                'Wanneer moet je waarschuwingslichten gebruiken?',
            ],
            'Behavior & traffic insight' => [
                'Hoe ga je om met agressieve bestuurders?',
                'Wat is defensief rijden?',
                'Hoe herken je potentiële gevaren?',
                'Wanneer moet je extra voorzichtig zijn?',
                'Hoe ga je om met agressie in het verkeer?',
                'Wat zijn de tekenen van vermoeidheid bij bestuurders?',
                'Hoe deel je de weg met fietsers?',
                'Wanneer moet je niet rijden?',
                'Hoe ga je om met noodsituaties?',
                'Wat is situationeel bewustzijn?',
            ],
            'Vehicle knowledge, cargo & environment' => [
                'Hoe vaak moet je de bandenspanning controleren?',
                'Welke veiligheidsuitrusting is vereist?',
                'Hoe moet je lading vastzetten?',
                'Wanneer moet je voertuigonderhoud uitvoeren?',
                'Wat zijn de tekenen van remproblemen?',
                'Hoe verminder je brandstofverbruik?',
                'Wanneer moet je ruitenwissers vervangen?',
                'Wat is de juiste spiegelafstelling?',
                'Hoe ga je om met voertuignoodsituaties?',
                'Wat zijn milieuvriendelijke rijpraktijken?',
            ],
            'Legislation & special circumstances' => [
                'Welke documenten moet je bij je hebben tijdens het rijden?',
                'Wanneer is verzekeringsdekking vereist?',
                'Wat zijn de boetes voor te snel rijden?',
                'Hoe ga je om met een verkeersongeval?',
                'Wanneer kan je rijbewijs worden ingetrokken?',
                'Wat zijn de regels voor nachtelijk rijden?',
                'Hoe rijd je door een bouwplaats?',
                'Wat zijn de wetten met betrekking tot mobiele telefoons?',
                'Wanneer zijn winterbanden verplicht?',
                'Wat zijn de regels voor internationaal rijden?',
            ],
        ];

        $categoryQuestions = $questions[$categoryName] ?? [
            "Voorbeeldvraag $number voor $categoryName?",
        ];

        $index = ($number - 1) % count($categoryQuestions);
        return $categoryQuestions[$index];
    }

    /**
     * Generate Dutch translation for question explanation
     *
     * @param string $categoryName The category name
     * @param int $number The question number
     * @return string The Dutch explanation
     */
    private function generateQuestionExplanationNl(string $categoryName, int $number): string
    {
        $explanations = [
            'Traffic signs & traffic rules' => [
                'In woonwijken is de snelheidslimiet doorgaans 30-50 km/u, afhankelijk van lokale regelgeving. Deze lagere snelheid stelt bestuurders in staat snel te reageren op voetgangers, vooral kinderen, en geparkeerde auto\'s.',
                'Richtingaanwijzers moeten ten minste 30 meter voor het maken van een bocht of rijstrookwisseling worden ingeschakeld. Dit geeft andere bestuurders voldoende waarschuwing van je intenties en helpt ongelukken te voorkomen.',
                'Een doorgetrokken witte lijn geeft aan dat het wisselen van rijstrook verboden is. Het wordt gebruikt om verkeersstroken te scheiden waar het wisselen van rijstrook gevaarlijk zou zijn, zoals bij kruispunten of op bochtige wegen.',
                'Bij een kruising met vier stopborden heeft het voertuig dat het eerst aankomt voorrang. Als twee voertuigen gelijktijdig aankomen, heeft het voertuig aan de rechterkant voorrang.',
                'Inhalen is alleen legaal wanneer er een onderbroken gele lijn aan jouw kant is, het zicht goed is en je de manoeuvre veilig kunt voltooien zonder de snelheidslimiet te overschrijden.',
                'Bij het naderen van een schoolzone moet je je snelheid verlagen tot de aangegeven limiet (meestal 20-30 km/u tijdens schooluren) en goed letten op kinderen die de straat oversteken.',
                'De aanbevolen volgafstand is minimaal 2-3 seconden onder goede omstandigheden. Dit kan worden gemeten door een vast punt te kiezen en de seconden te tellen tussen wanneer de auto voor je het passeert en wanneer jij het doet.',
                'De twee-secondenregel helpt een veilige volgafstand te bewaren. Het geeft je genoeg tijd om te reageren en veilig te remmen als het voertuig voor je plotseling stopt.',
                'Je moet voorrang verlenen aan voetgangers op gemarkeerde zebrapaden, bij kruispunten en wanneer ze je pad kruisen met een groen voetgangerslicht.',
                'Een onderbroken gele lijn geeft aan dat inhalen is toegestaan wanneer het veilig is, met duidelijk zicht en geen tegemoetkomend verkeer.',
            ],
            'Right of way & letting go' => [
                'Bij een ongeregeld kruispunt moet je voorrang verlenen aan voertuigen die al op het kruispunt zijn en aan voertuigen die van rechts naderen.',
                'Je moet voorrang verlenen aan tegemoetkomend verkeer bij het linksaf slaan, bij het invoegen op een snelweg en wanneer het tegemoetkomend verkeer voorrang heeft.',
                'Bij het naderen van een rotonde moet je voorrang verlenen aan verkeer dat al in de cirkel zit. Geef richting aan bij het verlaten en handhaaf een gestage snelheid binnen de rotonde.',
                'Bij het invoegen op een snelweg heeft het verkeer dat al op de snelweg rijdt voorrang. Je moet je snelheid aanpassen om veilig in te voegen in een opening in het verkeer.',
                'Geef altijd voorrang aan voetgangers op gemarkeerde zebrapaden, of er nu een signaal is of niet. Voetgangers hebben absoluut voorrang in deze gebieden.',
                'Bij het linksaf slaan op een kruispunt moet je voorrang verlenen aan tegemoetkomend verkeer en aan voetgangers die je pad kruisen.',
                'Wanneer twee voertuigen gelijktijdig bij een kruising met vier stopborden aankomen, heeft het voertuig aan de rechterkant voorrang. Bij recht tegenover elkaar heeft het rechtdoorgaande voertuig voorrang boven het afslaande voertuig.',
                'Je moet onmiddellijk naar rechts rijden en stoppen wanneer een hulpvoertuig nadert met lichten en sirenes. Maak ruimte voor het hulpvoertuig om te passeren.',
                'Fietsers hebben dezelfde rechten als voertuigen op de weg. Geef ze minimaal 1 meter ruimte bij het passeren en verlenen hun voorrang in fietspaden.',
                'Ga alleen het verkeersplein in wanneer er een veilige opening is. Blijf in je rijstrook, geef richting aan voor het verlaten en verlenen voorrang aan voetgangers bij zebrapaden bij uitgangen.',
            ],
            'Speed & distance' => [
                'De minimale veilige volgafstand is minimaal 2-3 seconden op droge wegen. Dit neemt toe tot 4-5 seconden in regen en nog meer in sneeuw of ijs.',
                'Natte, ijzige of besneeuwde omstandigheden vergroten de remafstand aanzienlijk. Op natte wegen kan de remafstand verdubbelen, en op ijs kan deze met 10 keer of meer toenemen.',
                'Snelheidslimieten op snelwegen variëren per land en regio, meestal tussen 100-130 km/u. Houd je altijd aan aangegeven limieten en pas aan voor verkeers- en weersomstandigheden.',
                'Vergroot je volgafstand bij slecht weer, druk verkeer, wanneer je wordt opgejaagd of wanneer je een zware lading vervoert. Dit biedt meer reactietijd.',
                'Kies een vast punt vooruit, en wanneer het voertuig voor je het passeert, tel de seconden tot je hetzelfde punt bereikt. Dit moet minimaal 2-3 seconden zijn.',
                'De stopafstand wordt beïnvloed door snelheid, wegomstandigheden, voertuiggewicht, remtoestand, bandentoestand en reactietijd van de bestuurder. Hogere snelheden vergroten de stopafstand exponentieel.',
                'Verhoog de snelheid alleen wanneer de wegomstandigheden goed zijn, het zicht helder is, het verkeer licht is en je ruim binnen de aangegeven snelheidslimieten blijft.',
                'Verminder de snelheid bij regen, mist, sneeuw, \'s nachts, in bouwzones en in woonwijken. Pas je snelheid aan aan de omstandigheden, niet alleen aan de aangegeven limiet.',
                'De drie-secondenregel is een methode om een veilige volgafstand te waarborgen. Kies een herkenningspunt en tel hoe lang het duurt om het te bereiken nadat de auto voor je het passeert.',
                'Gebruik waarschuwingslichten wanneer je voertuig defect is, bij noodstops of wanneer je aanzienlijk langzamer rijdt dan de verkeersstroom. Wetten variëren per jurisdictie.',
            ],
            'Behavior & traffic insight' => [
                'Blijf kalm, vermijd oogcontact, reageer niet op provocatie en creëer ruimte tussen jouw voertuig en de agressieve bestuurder. Overweeg de politie te bellen als het gedrag bedreigend is.',
                'Defensief rijden betekent anticiperen op potentiële gevaren, veilige afstanden bewaren, bewust zijn van andere bestuurders en altijd een ontsnappingsroute plannen.',
                'Let op onregelmatig rijgedrag, remlichten vooruit, voetgangers bij de weg, dieren, wegafval, weerveranderingen en voertuigen in dode hoeken.',
                'Wees extra voorzichtig in schoolzones, woonwijken, tijdens de spits, bij slecht weer, \'s nachts en wanneer je hulpdiensten ziet.',
                'Ga niet in discussie en vermijd oogcontact. Blijf kalm, vermijd agressieve gebaren en verwijder jezelf uit de situatie door van rijstrook te wisselen of veilig te stoppen.',
                'Tekenen zijn frequent gapen, zware oogleden, uit de rijstrook drijven, uitgangen missen, onvermogen om de laatste kilometers te herinneren en moeite met focussen.',
                'Geef fietsers ruimte (minimaal 1 meter), controleer dode hoeken voor het afslaan of wisselen van rijstrook, wees geduldig en verwacht plotselinge bewegingen of stops.',
                'Vermijd rijden wanneer je extreem moe bent, onder invloed van alcohol of drugs bent, emotioneel van streek bent of medicijnen gebruikt die slaperigheid veroorzaken.',
                'Blijf kalm, behoud controle, stop veilig indien mogelijk, gebruik waarschuwingslichten, bel om hulp indien nodig en volg juiste ongevalprocedures.',
                'Situationeel bewustzijn betekent voortdurend je omgeving scannen, spiegels controleren, acties van andere weggebruikers anticiperen en gefocust blijven op rijden.',
            ],
            'Vehicle knowledge, cargo & environment' => [
                'Controleer de bandenspanning minimaal eenmaal per maand en voor lange ritten. Juiste bandenspanning verbetert brandstofefficiëntie, bandlevensduur en voertuigbeheersing.',
                'Vereiste veiligheidsuitrusting omvat: reserveband of reparatieset, waarschuwingsdriehoek, EHBO-kit, brandblusser (in sommige regio\'s), reflecterend vest en werkende lichten.',
                'Zet lading vast met geschikte spanriemen of netten, verdeel gewicht gelijkmatig, overbelast niet en zorg dat niets je zicht blokkeert of een projectiel kan worden.',
                'Volg het onderhoudsschema van de fabrikant voor olieverversingen, bandenrotaties, reminspecties en vloeistofcontroles. Regelmatig onderhoud voorkomt storingen en verlengt de levensduur van het voertuig.',
                'Waarschuwingssignalen zijn piepende of schurende geluiden, zacht rempedaal, voertuig dat naar één kant trekt of verhoogde stopafstand. Laat remmen onmiddellijk inspecteren.',
                'Verminder brandstofverbruik door gestage snelheden te handhaven, snelle acceleratie te vermijden, banden op juiste spanning te houden, overtollig gewicht te verwijderen en ritten te combineren.',
                'Vervang ruitenwissers wanneer ze strepen achterlaten, gebieden overslaan of geluid maken. Dit is doorgaans elke 6-12 maanden, omdat versleten ruitenwissers het zicht en de veiligheid verminderen.',
                'Stel spiegels zo af dat je achter en opzij kunt zien met minimale hoofdbeweging. Zijspiegels moeten een klein deel van je voertuig tonen en het zicht op aangrenzende rijstroken maximaliseren.',
                'Bij storingen, stop veilig, zet waarschuwingslichten aan, plaats waarschuwingsdriehoek, blijf bij het voertuig als het veilig is en bel voor hulp. Bij brand, evacueer onmiddellijk.',
                'Milieuvriendelijke praktijken omvatten: gestage snelheden handhaven, stationair draaien vermijden, regelmatig onderhoud, juiste bandenspanning, onnodige gewicht verwijderen en ritten combineren.',
            ],
            'Legislation & special circumstances' => [
                'Je moet een geldig rijbewijs, voertuigregistratie en verzekeringsbewijs bij je hebben. In sommige regio\'s moet je ook een identiteitskaart bij je hebben.',
                'Verzekeringsdekking is vereist voordat je een voertuig op openbare wegen bestuurt. Minimale dekking omvat doorgaans wettelijke aansprakelijkheid. Aanvullende dekking wordt aanbevolen.',
                'Boetes voor te snel rijden omvatten doorgaans geldboetes (toenemend met snelheidsoverschrijding), strafpunten op rijbewijs, rijbewijsschorsing voor ernstige overtredingen en mogelijke strafrechtelijke vervolging voor extreem te snel rijden.',
                'Stop onmiddellijk als het veilig is, controleer op verwondingen, bel hulpdiensten indien nodig, wissel informatie uit met andere partijen, documenteer de scène en meld je verzekeringsmaatschappij.',
                'Rijbewijzen kunnen worden ingetrokken voor het verzamelen van te veel strafpunten, rijden onder invloed, roekeloze rijden, het verlaten van ongevallocaties of het niet betalen van verkeersboetes.',
                '\'s Nachts, gebruik dimlicht in bebouwde gebieden en grootlicht op donkere wegen wanneer er geen tegemoetkomend verkeer is. Verminder snelheid en vergroot volgafstand vanwege verminderd zicht.',
                'In bouwzones, verminder snelheid tot aangegeven limieten, blijf alert op arbeiders en apparatuur, volg omleidingsborden en wees voorbereid op plotselinge stops of rijstrookwisselingen.',
                'Het gebruik van handheld mobiele telefoons tijdens het rijden is illegaal in de meeste jurisdicties. Handsfree-apparaten kunnen zijn toegestaan, maar elke afleiding kan gevaarlijk zijn.',
                'Winterbandvereisten variëren per regio. In gebieden met sneeuw en ijs zijn winterbanden vaak verplicht tijdens specifieke maanden of wanneer omstandigheden dit vereisen.',
                'Internationaal rijden vereist doorgaans je nationale rijbewijs en een internationaal rijbewijs (IDP). Onderzoek de vereisten van het bestemmingsland voordat je reist.',
            ],
        ];

        $categoryExplanations = $explanations[$categoryName] ?? [
            "Dit is een gedetailleerde uitleg voor vraag $number in de categorie $categoryName. Het biedt context en redenering voor het juiste antwoord.",
        ];

        $index = ($number - 1) % count($categoryExplanations);
        return $categoryExplanations[$index];
    }

    /**
     * Generate Dutch translation for answer text
     *
     * @param int $optionNumber The answer option number
     * @return string The Dutch answer text
     */
    private function generateAnswerTextNl(int $optionNumber): string
    {
        $answerSets = [
            1 => [
                '30 km/u', 'Altijd voor het afslaan', 'Niet oversteken toegestaan',
                'De eerste die aankomt', 'Op rechte wegen met duidelijk zicht',
                '2 seconden minimum', 'Onmiddellijk stoppen', 'Controleer eerst de spiegels'
            ],
            2 => [
                '50 km/u', 'Alleen bij het wisselen van rijstrook', 'Rijstrookscheiding',
                'Voertuigen aan de rechterkant', 'Nooit in schoolzones',
                '3 seconden minimum', 'Aangeven en opzij rijden', 'Controleer dode hoeken'
            ],
            3 => [
                '70 km/u', 'Bij het verlaten van een parkeerplaats', 'Je mag eroverheen',
                'Het grotere voertuig', 'Alleen op snelwegen',
                '4 seconden minimum', 'Blijf doorrijden', 'Pas snelheid geleidelijk aan'
            ],
            4 => [
                '100 km/u', 'Alleen op snelwegen', 'Rijbaanmarkering',
                'Wie als tweede aankomt', 'Wanneer de weg leeg is',
                '5 seconden minimum', 'Knipperlicht gebruiken', 'Handhaaf huidige snelheid'
            ],
        ];

        $options = $answerSets[$optionNumber] ?? ['Standaard antwoord ' . $optionNumber];
        return $options[array_rand($options)];
    }
}
