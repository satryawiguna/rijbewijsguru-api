<?php

namespace App\Repositories;

use App\Enums\StudentExamStatus;
use App\Models\StudentExam;
use App\Models\StudentAnswer;
use App\Models\Exam;
use App\Repositories\Contracts\IStudentExamRepository;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class StudentExamRepository implements IStudentExamRepository
{
    /**
     * Find a student exam by ID.
     *
     * @param string $id
     * @return StudentExam|null
     */
    public function findById(string $id): ?StudentExam
    {
        return StudentExam::withoutGlobalScope('has_exam')
            ->with(['exam', 'user', 'studentAnswers'])
            ->find($id);
    }

    /**
     * Create a new student exam.
     *
     * @param array $data
     * @return StudentExam
     */
    public function create(array $data): StudentExam
    {
        return StudentExam::create($data);
    }

    /**
     * Update an existing student exam.
     *
     * @param string $id
     * @param array $data
     * @return bool
     */
    public function update(string $id, array $data): bool
    {
        $studentExam = $this->findById($id);
        
        if (!$studentExam) {
            return false;
        }

        return $studentExam->update($data);
    }

    /**
     * Find ongoing student exam for a user and exam.
     *
     * @param string $userId
     * @param int $examId
     * @return StudentExam|null
     */
    /**
     * Find ongoing student exam for a user and optionally an exam.
     *
     * @param string $userId
     * @param int|null $examId
     * @return StudentExam|null
     */
    public function findOngoingExam(string $userId, ?int $examId = null): ?StudentExam
    {
        $query = StudentExam::withoutGlobalScope('has_exam')
            ->where('exam_id','!=',null)
            ->where('user_id', $userId)
            ->where('status', StudentExamStatus::ON_GOING->value);

        if ($examId !== null) {
            $query->where('exam_id', $examId);
        }

        return $query->first();
    }
    public function findOngoingExercise(string $userId, ?int $examId = null): ?StudentExam
    {
        $query = StudentExam::withoutGlobalScope('has_exam')
            ->where('exam_id',null)
            ->where('user_id', $userId)
            ->where('status', StudentExamStatus::ON_GOING->value);

        if ($examId !== null) {
            $query->where('exam_id', $examId);
        }

        return $query->first();
    }

    /**
     * Check if user has completed previous exams in sequence.
     * Returns true if all exams with lower sequence in same category have been passed.
     *
     * @param string $userId
     * @param int $categoryId
     * @param int $sequence
     * @return bool
     */
    public function hasPreviousExamsPassed(string $userId, int $categoryId, int $sequence): bool
    {
        // If this is the first exam (sequence 1), no prerequisite needed
        if ($sequence <= 1) {
            return true;
        }

        // Get all exams in the same category with lower sequence
        $previousExams = Exam::where('category_id', $categoryId)
            ->where('sequence', '<', $sequence)
            ->pluck('id');

        // If no previous exams exist, allow starting
        if ($previousExams->isEmpty()) {
            return true;
        }

        // Check if user has passed all previous exams
        $passedCount = StudentExam::where('user_id', $userId)
            ->whereIn('exam_id', $previousExams)
            ->where('status', StudentExamStatus::PASSED->value)
            ->distinct('exam_id')
            ->count('exam_id');

        // User must have passed all previous exams
        return $passedCount === $previousExams->count();
    }

    /**
     * Check if user has taken (attempted) all previous exams in sequence.
     * Returns true if all exams with lower sequence (globally, not just same category) have been taken.
     * Student can proceed to next exam even if they FAILED the previous one.
     * Note: Exams with sequence 0 are excluded from prerequisite checks (non-sequential exams).
     *
     * @param string $userId
     * @param int $categoryId (not used - kept for interface compatibility)
     * @param int $sequence
     * @return bool
     */
    public function hasPreviousExamsTaken(string $userId, $categoryId, int $sequence): bool
    {
        // If this is sequence 0 or 1, no prerequisite needed
        if ($sequence <= 1) {
            return true;
        }
        
        // Get all exams with lower sequence (globally, not filtered by category)
        // Exclude sequence 0 exams as they are non-sequential
        // This allows students to proceed after failing an exam
        $previousExams = Exam::where('sequence', '<', $sequence)
            ->where('sequence', '>', 0)
            ->pluck('id');

        // If no previous exams exist, allow starting
        if ($previousExams->isEmpty()) {
            return true;
        }

        // Check if user has taken all previous exams (PASSED or FAILED status)
        // This means even if they failed, they can proceed to the next exam
        $takenCount = StudentExam::where('user_id', $userId)
            ->whereIn('exam_id', $previousExams)
            ->whereIn('status', [
                StudentExamStatus::PASSED->value,
                StudentExamStatus::FAILED->value
            ])
            ->distinct('exam_id')
            ->count('exam_id');

        // User must have taken all previous exams (regardless of pass/fail)
        return $takenCount === $previousExams->count();
    }

    /**
     * Get all student exams for a user and exam.
     *
     * @param string $userId
     * @param int $examId
     * @return Collection
     */
    public function getStudentExamHistory(string $userId, int $examId): Collection
    {
        return StudentExam::where('user_id', $userId)
            ->where('exam_id', $examId)
            ->orderBy('created_at', 'desc')
            ->get();
    }

    /**
     * Check if student has any passed exam for specific exam ID.
     *
     * @param string $userId
     * @param int $examId
     * @return bool
     */
    public function hasPassedExam(string $userId, int $examId): bool
    {
        return StudentExam::where('user_id', $userId)
            ->where('exam_id', $examId)
            ->where('status', StudentExamStatus::PASSED->value)
            ->exists();
    }

    /**
     * {@inheritdoc}
     */
    public function getOngoingExamIds(string $userId, array $examIds): Collection
    {
        if (empty($examIds)) {
            return collect();
        }

        return StudentExam::where('user_id', $userId)
            ->whereIn('exam_id', $examIds)
            ->where('status', StudentExamStatus::ON_GOING->value)
            ->distinct('exam_id')
            ->pluck('exam_id');
    }

    /**
     * {@inheritdoc}
     */
    public function getPassedExamIds(string $userId, array $examIds): Collection
    {
        if (empty($examIds)) {
            return collect();
        }

        return StudentExam::where('user_id', $userId)
            ->whereIn('exam_id', $examIds)
            ->where('status', StudentExamStatus::PASSED->value)
            ->distinct('exam_id')
            ->pluck('exam_id');
    }

    /**
     * {@inheritdoc}
     */
    public function getFailedExamIds(string $userId, array $examIds): Collection
    {
        if (empty($examIds)) {
            return collect();
        }

        return StudentExam::where('user_id', $userId)
            ->whereIn('exam_id', $examIds)
            ->where('status', StudentExamStatus::FAILED->value)
            ->distinct('exam_id')
            ->pluck('exam_id');
    }

    /**
     * {@inheritdoc}
     */
    public function getDashboardStatistics(string $userId): array
    {
        // 1) Total unique exams taken (any status)
        $totalExams = StudentExam::where('user_id', $userId)
            ->distinct('exam_id')
            ->count('exam_id');

        // 2) Passed unique exams (at least one PASSED attempt)
        $passedExams = StudentExam::where('user_id', $userId)
            ->where('status', StudentExamStatus::PASSED->value)
            ->distinct('exam_id')
            ->count('exam_id');

        // 3) Average of highest score per exam
        // Subquery: per exam pick MAX(score), ignoring NULLs
        $perExamMaxSub = StudentExam::query()
            ->select('exam_id', DB::raw('MAX(score) as max_score'))
            ->where('user_id', $userId)
            ->whereNotNull('score')
            ->groupBy('exam_id');

        $avgRow = DB::query()
            ->fromSub($perExamMaxSub, 's')
            ->selectRaw('AVG(s.max_score) as avg_score')
            ->first();

        $averageScore = $avgRow?->avg_score !== null ? (float) $avgRow->avg_score : 0.0;

        // 4) Study streak (longest consecutive daily streak)
        // Collect distinct dates when an exam was started
        $dates = StudentExam::where('user_id', $userId)
            ->whereNotNull('taken_start_date')
            ->orderBy('taken_start_date', 'asc')
            ->select(DB::raw('DATE(taken_start_date) as d'))
            ->pluck('d')
            ->unique()
            ->values()
            ->all();

        $maxStreak = 0;
        $currentStreak = 0;
        $prevDate = null;

        foreach ($dates as $dateStr) {
            $date = \Carbon\Carbon::parse($dateStr)->startOfDay();
            if ($prevDate === null) {
                $currentStreak = 1;
            } else {
                $diff = $prevDate->diffInDays($date);
                if ($diff === 1) {
                    // consecutive day
                    $currentStreak += 1;
                } elseif ($diff >= 0) {
                    // same day already deduped, or gap reset
                    $currentStreak = 1;
                }
            }
            $maxStreak = max($maxStreak, $currentStreak);
            $prevDate = $date;
        }

        return [
            'total_exams' => (int) $totalExams,
            'passed_exams' => (int) $passedExams,
            'average_score' => round($averageScore, 0),
            'study_streak_days' => (int) $maxStreak,
        ];
    }

    /**
     * {@inheritdoc}
     */
    public function getAchievements(string $userId): array
    {
        // Get statistics to determine unlocked achievements
        $stats = $this->getDashboardStatistics($userId);
        
        // Get total questions answered by the student
        $totalQuestionsAnswered = StudentAnswer::whereHas('studentExam', function ($query) use ($userId) {
            $query->where('user_id', $userId);
        })->distinct('question_id')->count('question_id');
        
        // Check if student has a perfect exam (100% score)
        $hasPerfectExam = StudentExam::where('user_id', $userId)
            ->where('score', 100)
            ->exists();
        
        // Check if student has improved score by 10%
        $hasImprovedScore = $this->hasImprovedScoreBy10Percent($userId);
        
        // Check if student has completed exam within 10 minutes (600 seconds)
        $hasFastExam = StudentExam::where('user_id', $userId)
            ->whereNotNull('taken_start_date')
            ->whereNotNull('taken_end_date')
            ->whereRaw('TIMESTAMPDIFF(SECOND, taken_start_date, taken_end_date) <= 600')
            ->exists();
        
        // Define all achievements with their unlock criteria
        $achievements = [
            [
                'title' => 'Startmotor',
                'description' => 'First exam done!',
                'icon' => '<span class="material-icons text-white">key</span>',
                'color' => $stats['total_exams'] >= 1 ? 'green' : 'gray',
                'unlocked' => $stats['total_exams'] >= 1,
            ],
            [
                'title' => 'Heet op de weg',
                'description' => '3 dagen streak',
                'icon' => '<span class="material-icons text-white">local_fire_department</span>',
                'color' => $stats['study_streak_days'] >= 3 ? 'orange' : 'gray',
                'unlocked' => $stats['study_streak_days'] >= 3,
            ],
            [
                'title' => 'Kilometervreter',
                'description' => '250 vragen gedaan',
                'icon' => '<span class="material-icons text-white">multiple_stop</span>',
                'color' => $totalQuestionsAnswered >= 250 ? 'blue' : 'gray',
                'unlocked' => $totalQuestionsAnswered >= 250,
            ],
            [
                'title' => 'Perfectie op wielen',
                'description' => 'Foutloos examen',
                'icon' => '<span class="material-icons text-white">check_circle</span>',
                'color' => $hasPerfectExam ? 'purple' : 'gray',
                'unlocked' => $hasPerfectExam,
            ],
            [
                'title' => 'Op de goede weg',
                'description' => 'Score met 10% verbeterd',
                'icon' => '<span class="material-icons text-white">trending_up</span>',
                'color' => $hasImprovedScore ? 'teal' : 'gray',
                'unlocked' => $hasImprovedScore,
            ],
            [
                'title' => 'Snelheidsduivel',
                'description' => 'Examen binnen 10 min.',
                'icon' => '<span class="material-icons text-white">speed</span>',
                'color' => $hasFastExam ? 'red' : 'gray',
                'unlocked' => $hasFastExam,
            ],
        ];
        
        // Check if all other achievements are unlocked for "Guru"
        $allUnlocked = collect($achievements)->every(fn($achievement) => $achievement['unlocked']);
        
        $achievements[] = [
            'title' => 'Guru',
            'description' => 'Alle achievements',
            'icon' => '<span class="material-icons text-white">diamond</span>',
            'color' => $allUnlocked ? 'yellow' : 'gray',
            'unlocked' => $allUnlocked,
        ];
        
        $achievements[] = [
            'title' => 'Finish',
            'description' => 'Examen gehaald!',
            'icon' => '<span class="material-icons text-white">flag</span>',
            'color' => $stats['passed_exams'] >= 1 ? 'cyan' : 'gray',
            'unlocked' => $stats['passed_exams'] >= 1,
        ];
        
        return $achievements;
    }

    /**
     * Check if student has improved their score by at least 10% between attempts.
     *
     * @param string $userId
     * @return bool
     */
    private function hasImprovedScoreBy10Percent(string $userId): bool
    {
        // Get all exams grouped by exam_id with at least 2 attempts
        $examGroups = StudentExam::where('user_id', $userId)
            ->whereNotNull('score')
            ->orderBy('taken_start_date', 'asc')
            ->get()
            ->groupBy('exam_id');
        
        foreach ($examGroups as $examId => $attempts) {
            if ($attempts->count() < 2) {
                continue;
            }
            
            // Check consecutive attempts for improvement
            for ($i = 1; $i < $attempts->count(); $i++) {
                $previousScore = $attempts[$i - 1]->score;
                $currentScore = $attempts[$i]->score;
                
                if ($currentScore >= $previousScore + 10) {
                    return true;
                }
            }
        }
        
        return false;
    }

    /**
     * Get the next available exam for a user.
     * Next exam is the lowest sequence exam where all previous sequence exams
     * have been taken (status PASSED or FAILED).
     * Note: Exams with sequence 0 are excluded from sequential progression.
     *
     * @param string $userId
     * @return Exam|null
     */
    public function getNextAvailableExam(string $userId): ?Exam
    {
        // Get all exam IDs that the user has taken (PASSED or FAILED)
        $takenExamIds = StudentExam::where('user_id', $userId)
            ->whereIn('status', [
                StudentExamStatus::PASSED->value,
                StudentExamStatus::FAILED->value
            ])
            ->distinct('exam_id')
            ->pluck('exam_id');

        // Find the next exam by sequence that hasn't been taken yet
        // and where all previous sequence exams (excluding sequence 0) have been taken
        /** @var \Illuminate\Database\Eloquent\Collection<int, Exam> $allExams */
        $allExams = Exam::where('sequence', '>', 0)
            ->published()
            ->orderBy('sequence', 'asc')
            ->get();

        foreach ($allExams as $exam) {
            // Skip if this exam has already been taken
            if ($takenExamIds->contains($exam->id)) {
                continue;
            }

            // Check if all previous sequence exams have been taken
            if ($this->hasPreviousExamsTaken($userId, $exam->category_id, $exam->sequence)) {
                return $exam;
            }
        }

        // No next exam available
        return null;
    }

    /**
     * Find a specific student answer by student exam ID and question ID.
     *
     * @param string $studentExamId
     * @param string $questionId
     * @return \App\Models\StudentAnswer|null
     */
    public function findStudentAnswerByExamAndQuestion(string $studentExamId, string $questionId): ?\App\Models\StudentAnswer
    {
        return StudentAnswer::withoutGlobalScope('student_exam_has_exam')
            ->where('student_exam_id', $studentExamId)
            ->where('question_id', $questionId)
            ->with([
                'studentExam' => function($query) {
                    $query->withoutGlobalScope('has_exam')->with('exam');
                },
                'question.answers'
            ])
            ->first();
    }

    /**
     * Get student exam statistics for partner students.
     *
     * @param string $userId
     * @return array
     */
    public function getStudentExamStats(string $userId): array
    {
        // Count total exams taken (including both PASSED and FAILED, excluding ON_GOING)
        $totalExamsTaken = StudentExam::where('user_id', $userId)
            ->whereIn('status', [StudentExamStatus::PASSED->value, StudentExamStatus::FAILED->value])
            ->count();

        // Count passed exams
        $passedExams = StudentExam::where('user_id', $userId)
            ->where('status', StudentExamStatus::PASSED->value)
            ->count();

        // Get last exam taken date (most recent taken_end_date)
        $lastExam = StudentExam::where('user_id', $userId)
            ->whereIn('status', [StudentExamStatus::PASSED->value, StudentExamStatus::FAILED->value])
            ->whereNotNull('taken_end_date')
            ->orderBy('taken_end_date', 'desc')
            ->first();

        $lastExamTakenDate = $lastExam ? $lastExam->taken_end_date->toIso8601String() : null;

        return [
            'total_exams_taken' => $totalExamsTaken,
            'passed_exams' => $passedExams,
            'last_exam_taken_date' => $lastExamTakenDate,
        ];
    }

    /**
     * Get exam statistics for multiple students in a single bulk query.
     *
     * @param string[] $userIds
     * @return array<string, array{total_exams_taken:int,passed_count:int,success_rate_percent:int,last_exam_taken_date:string|null}>
     */
    public function getBulkExamStats(array $userIds): array
    {
        if (empty($userIds)) {
            return [];
        }

        $rows = StudentExam::whereIn('user_id', $userIds)
            ->whereIn('status', [StudentExamStatus::PASSED->value, StudentExamStatus::FAILED->value])
            ->selectRaw(
                'user_id,
                 COUNT(*) as total_exams_taken,
                 SUM(CASE WHEN status = ? THEN 1 ELSE 0 END) as passed_count,
                 MAX(taken_end_date) as last_exam_taken_date',
                [StudentExamStatus::PASSED->value]
            )
            ->groupBy('user_id')
            ->get();

        $result = [];
        foreach ($rows as $row) {
            $total  = (int) $row->total_exams_taken;
            $passed = (int) $row->passed_count;
            $result[$row->user_id] = [
                'total_exams_taken'    => $total,
                'passed_count'         => $passed,
                'success_rate_percent' => $total > 0 ? (int) round(($passed / $total) * 100) : 0,
                'last_exam_taken_date' => $row->last_exam_taken_date,
            ];
        }

        return $result;
    }
}

