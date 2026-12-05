<?php

namespace App\Console\Commands;

use App\Mail\ExamReminderMail;
use App\Models\User;
use App\Services\Contracts\ICategoryService;
use App\Services\Contracts\IStudentExamService;
use Carbon\Carbon;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;

class SendExamReminders extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'exam:send-reminders {--days=9 : Number of days before exam to send reminder}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Send exam reminder emails to students whose exam date is approaching';

    protected ICategoryService $categoryService;
    protected IStudentExamService $studentExamService;

    /**
     * Create a new command instance.
     */
    public function __construct(
        ICategoryService $categoryService,
        IStudentExamService $studentExamService
    ) {
        parent::__construct();
        $this->categoryService = $categoryService;
        $this->studentExamService = $studentExamService;
    }

    /**
     * Execute the console command.
     */
    public function handle()
    {
        $daysBeforeExam = (int) $this->option('days');
        $targetDate = Carbon::now()->addDays($daysBeforeExam)->format('Y-m-d');

        $this->info("Looking for students with exam date on {$targetDate} ({$daysBeforeExam} days from now)...");

        // Find students with exam_date matching the target date
        $students = User::role('student')
            ->whereHas('profile', function ($query) use ($targetDate) {
                $query->where('exam_date', $targetDate);
            })
            ->with('profile')
            ->get();

        if ($students->isEmpty()) {
            $this->info('No students found with exam date on ' . $targetDate);
            return Command::SUCCESS;
        }

        $this->info("Found {$students->count()} student(s) with exam date on {$targetDate}");

        $successCount = 0;
        $failureCount = 0;

        foreach ($students as $student) {
            try {
                $this->info("Processing student: {$student->email}");

                // Set locale based on student's profile preference (default to 'en' if not set)
                $locale = $student->profile->locale ?? 'en';
                app()->setLocale($locale);
                $this->info("  Locale set to: {$locale}");

                // Get student performance data
                $performanceData = $this->getStudentPerformanceData($student);

                // Prepare exam date formatted
                $examDateFormatted = Carbon::parse($student->profile->exam_date)->format('d-m-Y');

                // Send email
                Mail::to($student->email)->queue(
                    new ExamReminderMail(
                        $performanceData['name'],
                        $examDateFormatted,
                        $daysBeforeExam,
                        $performanceData['success_probability'],
                        $performanceData['total_exams'],
                        $performanceData['passed_exams'],
                        $performanceData['categories'],
                        $performanceData['weakest_categories'],
                        $performanceData['recommendation']
                    )
                );

                $successCount++;
                $this->info("✓ Reminder sent to {$student->email}");

                Log::info('Exam reminder sent', [
                    'student_id' => $student->id,
                    'student_email' => $student->email,
                    'exam_date' => $student->profile->exam_date,
                    'days_until_exam' => $daysBeforeExam,
                    'locale' => $locale,
                ]);

            } catch (\Exception $e) {
                $failureCount++;
                $this->error("✗ Failed to send reminder to {$student->email}: {$e->getMessage()}");

                Log::error('Failed to send exam reminder', [
                    'student_id' => $student->id,
                    'student_email' => $student->email,
                    'error' => $e->getMessage(),
                    'trace' => $e->getTraceAsString()
                ]);
            }
        }

        $this->newLine();
        $this->info("Summary:");
        $this->info("✓ Successfully sent: {$successCount}");
        if ($failureCount > 0) {
            $this->error("✗ Failed: {$failureCount}");
        }

        return Command::SUCCESS;
    }

    /**
     * Get student performance data similar to the partner performance endpoint.
     *
     * @param User $student
     * @return array
     */
    private function getStudentPerformanceData(User $student): array
    {
        // Get success probability and exam stats
        $probability = $this->studentExamService->calculateSuccessProbability($student->id);

        // Get all categories
        $allCategories = $this->categoryService->listCategories();

        // Get categories with student performance data
        $categoriesWithPerformance = $this->categoryService->listCategoriesForStudent($student->id);

        // Get weakest categories
        $weakestCategories = $this->categoryService->getWeakestCategories($student->id);

        // Create a map of student performance data by category name
        $performanceMap = $categoriesWithPerformance->keyBy('name');

        // Format categories data - show all categories, with performance data when available
        $categories = $allCategories->map(function ($category) use ($performanceMap) {
            // Get performance data if student has attempted this category
            $performance = $performanceMap->get($category->name);
            $totalQuestions = $performance ? $performance->questions_count : 0;
            $correctAnswers = $performance ? $performance->correct_answer_count : 0;

            $correctRate = $totalQuestions > 0
                ? round(($correctAnswers / $totalQuestions) * 100)
                : 0;

            return [
                'name' => $category->name,
                'emoji' => $category->icon ?? '📚',
                'correct_rate' => $correctRate,
                'color' => $category->color ?? 'gray',
                'total_questions' => $totalQuestions,
                'correct_answers' => $correctAnswers,
            ];
        })->values()->toArray();

        // Format weakest categories for display
        $weakestCategoriesFormatted = $weakestCategories->map(function ($categoryData) use ($allCategories) {
            // Find the full category to get icon
            $category = $allCategories->firstWhere('name', $categoryData['name']);
            $icon = $category ? ($category->icon ?? '📚') : '📚';
            return $icon . ' ' . $categoryData['name'];
        })->toArray();

        // Generate personalized recommendation
        $firstName = $student->profile?->first_name ?? 'De leerling';
        $lastName = $student->profile?->last_name ?? '';
        $fullName = trim($firstName . ' ' . $lastName);

        $recommendation = $this->generateRecommendation(
            $fullName,
            $weakestCategoriesFormatted,
            $probability['success_probability']
        );

        return [
            'name' => $fullName,
            'success_probability' => round($probability['success_probability']),
            'total_exams' => $probability['total_exams_taken'],
            'passed_exams' => $probability['passed_exams'],
            'categories' => $categories,
            'weakest_categories' => $weakestCategoriesFormatted,
            'recommendation' => $recommendation,
        ];
    }

    /**
     * Generate personalized recommendation for a student.
     *
     * @param string $studentName
     * @param array $weakestCategories
     * @param float $successProbability
     * @return string
     */
    private function generateRecommendation(string $studentName, array $weakestCategories, float $successProbability): string
    {
        if (empty($weakestCategories)) {
            if ($successProbability >= 80) {
                return "{$studentName} doet het uitstekend! Blijf zo doorgaan en de rijexamen succes komt steeds dichterbij.";
            } elseif ($successProbability >= 60) {
                return "{$studentName} is goed op weg. Blijf regelmatig oefenen om de kennis scherp te houden.";
            } else {
                return "{$studentName} kan baat hebben bij meer oefening. Blijf regelmatig oefenen voor het beste resultaat.";
            }
        }

        $weakestCategoriesText = count($weakestCategories) > 1
            ? implode(' en ', array_slice($weakestCategories, 0, 2))
            : $weakestCategories[0];

        return "{$studentName} vindt {$weakestCategoriesText} nog wat lastig. Besteed hier extra aandacht aan — dat helpt je slagingskans!";
    }
}
