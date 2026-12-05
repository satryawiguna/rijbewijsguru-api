<?php

namespace App\Console\Commands;

use App\Enums\PartnerStudentStatus;
use App\Enums\StudentProgressUpdatePeriod;
use App\Mail\StudentProgressUpdateMail;
use App\Models\User;
use App\Services\Contracts\ICategoryService;
use App\Services\Contracts\IStudentExamService;
use Carbon\Carbon;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;

class SendStudentProgressUpdates extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'partner:send-progress-updates {--force : Force send regardless of schedule}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Send student progress update emails to partners based on their preferences';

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
        $today = Carbon::now();
        $isMonday = $today->isMonday();
        $isFirstDayOfMonth = $today->day === 1;
        $isForced = $this->option('force');

        $this->info('Starting student progress update process...');
        $this->info('Date: ' . $today->format('Y-m-d (l)'));
        $this->info('Is Monday: ' . ($isMonday ? 'Yes' : 'No'));
        $this->info('Is 1st of month: ' . ($isFirstDayOfMonth ? 'Yes' : 'No'));
        $this->info('Force send: ' . ($isForced ? 'Yes' : 'No'));

        // Determine which periods to process
        $periodsToProcess = [];
        
        if ($isForced) {
            $periodsToProcess = [
                StudentProgressUpdatePeriod::WEEKLY->value,
                StudentProgressUpdatePeriod::MONTHLY->value
            ];
            $this->warn('Forcing send for both weekly and monthly reports');
        } else {
            if ($isMonday) {
                $periodsToProcess[] = StudentProgressUpdatePeriod::WEEKLY->value;
            }
            if ($isFirstDayOfMonth) {
                $periodsToProcess[] = StudentProgressUpdatePeriod::MONTHLY->value;
            }
        }

        if (empty($periodsToProcess)) {
            $this->info('No reports scheduled for today. Weekly reports on Monday, Monthly on 1st of month.');
            return Command::SUCCESS;
        }

        $this->info('Processing periods: ' . implode(', ', $periodsToProcess));

        // Get partners who want to receive updates
        $partners = User::role('partner')
            ->whereHas('profile', function ($query) use ($periodsToProcess) {
                $query->whereIn('student_progress_update_period', $periodsToProcess);
            })
            ->with(['profile', 'partnerStudents' => function ($query) {
                $query->where('status', PartnerStudentStatus::ACTIVE->value)
                    ->with('student.profile');
            }])
            ->get();

        if ($partners->isEmpty()) {
            $this->info('No partners found with matching preferences.');
            return Command::SUCCESS;
        }

        $this->info("Found {$partners->count()} partner(s) to process");

        $successCount = 0;
        $failureCount = 0;

        foreach ($partners as $partner) {
            try {
                $period = $partner->profile->student_progress_update_period->value;
                
                // Skip if this period is not being processed today
                if (!in_array($period, $periodsToProcess)) {
                    continue;
                }

                $this->info("Processing partner: {$partner->email} (Period: {$period})");

                // Get active students
                $activeStudents = $partner->partnerStudents;

                if ($activeStudents->isEmpty()) {
                    $this->warn("Partner {$partner->email} has no active students. Skipping.");
                    continue;
                }

                // Prepare student performance data
                $studentsData = [];
                foreach ($activeStudents as $partnerStudent) {
                    $student = $partnerStudent->student;
                    
                    if (!$student) {
                        continue;
                    }

                    $performanceData = $this->getStudentPerformanceData($student);
                    $studentsData[] = $performanceData;
                }

                if (empty($studentsData)) {
                    $this->warn("No valid student data for partner {$partner->email}. Skipping.");
                    continue;
                }

                // Prepare report details
                $partnerName = $partner->profile->partner_name ?? $partner->name ?? 'Partner';
                $reportPeriod = $period === StudentProgressUpdatePeriod::WEEKLY->value ? 'weekly' : 'monthly';
                $reportDate = $today->format('d-m-Y');

                // Send email
                Mail::to($partner->email)->queue(
                    new StudentProgressUpdateMail(
                        $partnerName,
                        $studentsData,
                        $reportPeriod,
                        $reportDate
                    )
                );

                $successCount++;
                $studentCount = count($studentsData);
                $this->info("✓ Progress report queued for {$partner->email} ({$reportPeriod}, {$studentCount} students)");

                Log::info('Student progress update sent', [
                    'partner_id' => $partner->id,
                    'partner_email' => $partner->email,
                    'report_period' => $reportPeriod,
                    'student_count' => count($studentsData),
                    'date' => $today->format('Y-m-d'),
                ]);

            } catch (\Exception $e) {
                $failureCount++;
                $this->error("✗ Failed to send report to {$partner->email}: {$e->getMessage()}");

                Log::error('Failed to send student progress update', [
                    'partner_id' => $partner->id,
                    'partner_email' => $partner->email,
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

        // Format weakest categories for display (without emojis for PDF compatibility)
        $weakestCategoriesFormatted = $weakestCategories->map(function ($categoryData) {
            return $categoryData['name'];
        })->toArray();

        // Generate personalized recommendation
        $firstName = $student->profile?->first_name ?? 'De student';
        $lastName = $student->profile?->last_name ?? '';
        $fullName = trim($firstName . ' ' . $lastName);
        $email = $student->email ?? '';

        $recommendation = $this->generateRecommendation(
            $fullName,
            $weakestCategoriesFormatted,
            $probability['success_probability']
        );

        return [
            'name' => $fullName,
            'email' => $email,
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

        return "{$studentName} vindt {$weakestCategoriesText} nog wat lastig. Besteed hier samen extra aandacht aan tijdens de rijlessen — dat helpt de slagingskans!";
    }
}
