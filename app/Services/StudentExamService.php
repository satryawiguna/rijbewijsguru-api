<?php

namespace App\Services;

use App\Enums\StudentExamStatus;
use App\Models\StudentExam;
use App\Models\StudentAnswer;
use App\Models\Exam;
use App\Models\Subscription;
use App\Models\PartnerStudent;
use App\Services\Contracts\IStudentExamService;
use App\Repositories\Contracts\IStudentExamRepository;
use App\Repositories\Contracts\IExamRepository;
use App\Services\InputAnswerComparator;
use Illuminate\Support\Str;
use Illuminate\Support\Facades\DB;
use Carbon\Carbon;

class StudentExamService implements IStudentExamService
{
    protected IStudentExamRepository $studentExamRepository;
    protected IExamRepository $examRepository;

    public function __construct(
        IStudentExamRepository $studentExamRepository,
        IExamRepository $examRepository
    ) {
        $this->studentExamRepository = $studentExamRepository;
        $this->examRepository = $examRepository;
    }

    /**
     * Check if student has access via their own subscription or partner subscription.
     * 
     * @param string $userId
     * @return bool
     */
    protected function hasSubscriptionAccess(string $userId): bool
    {
        // 1. Check student's own active subscription
        $hasOwnSubscription = Subscription::where('user_id', $userId)
            ->where('status', 'active')
            ->where(function ($query) {
                $query->whereNull('end_date')
                    ->orWhere('end_date', '>', Carbon::now());
            })
            ->exists();

        if ($hasOwnSubscription) {
            return true;
        }

        // 2. Check if student has ACTIVE partner_student relationship
        $partnerStudent = PartnerStudent::where('student_id', $userId)
            ->where('status', 'ACTIVE')
            ->first();

        if (!$partnerStudent) {
            return false;
        }

        // 3. Check if the partner has an active subscription
        $hasPartnerSubscription = Subscription::where('user_id', $partnerStudent->partner_id)
            ->where('status', 'ACTIVE')
            // ->where(function ($query) {
            //     $query->whereNull('end_date')
            //         ->orWhere('end_date', '>', Carbon::now());
            // })
            ->exists();
        if(!$hasPartnerSubscription){
            throw new \InvalidArgumentException('Your partner subscription is no longer active, please contact your partner.');

        }

        return $hasPartnerSubscription;
    }

    /**
     * Start a new exam for a student.
     * Validates:
     * - Student has active subscription
     * - Exam exists and has questions
     * - Student has taken all previous exams in sequence (globally, not just same category)
     * - Student can proceed even if they FAILED the previous exam
     * - No ongoing exam for this exam ID
     *
     * Creates:
     * - StudentExam record with status 'ON GOING'
     * - StudentAnswer records for each question (answer field is initially null)
     *
     * @param string $userId
     * @param int $examId
     * @return StudentExam
     * @throws \InvalidArgumentException
     * @throws \Exception
     */
    public function startExam(string $userId, int $examId): StudentExam
    {
        // 1. Find exam first so we can check its sequence for demo users
        $exam = $this->examRepository->findById($examId);

        if (!$exam) {
            throw new \InvalidArgumentException('Exam not found.');
        }

        // 2. Check subscription access.
        // Demo users (no active subscription) are allowed to start sequence-1 exams only.
        if (!$this->hasSubscriptionAccess($userId)) {
            if ((int) ($exam->sequence ?? 0) !== 1) {
                throw new \InvalidArgumentException('You must have an active subscription or be enrolled under an active partner to start an exam.');
            }
        }

        // 3. Check if exam has questions
        $questions = $exam->questions;

        if ($questions->isEmpty()) {
            throw new \InvalidArgumentException('This exam has no questions available.');
        }

        // 4. Check if student has an ongoing exam for this exam ID
        $ongoingExam = $this->studentExamRepository->findOngoingExam($userId);

        if ($ongoingExam) {
            if($ongoingExam->exam_id == $examId){
                // var_dump($ongoingExam->id);
                return $this->studentExamRepository->findById($ongoingExam->id);
            }
            throw new \InvalidArgumentException('You already have an ongoing exam. Please complete or abandon it first.');
        }

        // 5. Check if student has taken all previous exams in sequence (globally, not just same category)
        // Student can proceed even if they failed the previous exam
        $hasPreviousExamsTaken = $this->studentExamRepository->hasPreviousExamsTaken(
            $userId,
            $exam->category_id,
            $exam->sequence
        );

        if (!$hasPreviousExamsTaken) {
            throw new \InvalidArgumentException('You must take all previous exams before starting this exam.');
        }

        // 6. Create StudentExam record with transaction
        try {
            return DB::transaction(function () use ($userId, $examId, $questions) {
                // Generate UUID for student exam
                $studentExamId = (string) Str::uuid();

                // Create StudentExam record
                $studentExam = $this->studentExamRepository->create([
                    'id' => $studentExamId,
                    'user_id' => $userId,
                    'exam_id' => $examId,
                    'taken_start_date' => Carbon::now(),
                    'status' => StudentExamStatus::ON_GOING,
                ]);

                // 7. Create StudentAnswer records (questions are not pre-shuffled)
                // The answer_text field will store comma-separated answer IDs when student submits
                $studentAnswers = [];
                foreach ($questions as $question) {
                    $studentAnswers[] = [
                        'id' => (string) Str::uuid(),
                        'student_exam_id' => $studentExamId,
                        'question_id' => $question->id,
                        'answer_text' => null,
                        'result' => null,
                        'created_at' => Carbon::now(),
                    ];
                }

                // Bulk insert student answers for better performance
                StudentAnswer::insert($studentAnswers);

                // Reload the student exam with relationships
                return $this->studentExamRepository->findById($studentExamId);
            });
        } catch (\Exception $e) {
            throw new \Exception('Failed to start exam: ' . $e->getMessage());
        }
    }

    /**
     * Start a new exercise for a student based on their weakest categories.
     * 
     * @param string $userId
     * @return StudentExam
     * @throws \InvalidArgumentException
     * @throws \Exception
     */
    public function startExercise(string $userId): StudentExam
    {
        // 1. Check if student has access via their own subscription or partner subscription
        if (!$this->hasSubscriptionAccess($userId)) {
            throw new \InvalidArgumentException('You must have an active subscription or be enrolled under an active partner to start an exercise.');
        }

        // 2. Check if student has an ongoing exam (not exercise)
        // $ongoingExam = $this->studentExamRepository->findOngoingExam($userId);
        $ongoingExam = $this->studentExamRepository->findOngoingExercise($userId);

        if ($ongoingExam) {
            // If it's an ongoing exercise (exam_id is null), return it with relationships loaded
            if ($ongoingExam->exam_id === null) {
                $existingExercise = $this->studentExamRepository->findById($ongoingExam->id);
                // Load relationships without global scopes for exercises
                $existingExercise->load([
                    'exam',
                    'user',
                    'studentAnswers' => function($query) {
                        $query->withoutGlobalScope('student_exam_has_exam')
                              ->with(['question.answers', 'question.translations', 'question.answers.translations']);
                    }
                ]);
                return $existingExercise;
            }
            // If it's an ongoing exam (exam_id is not null), prevent starting exercise
            throw new \InvalidArgumentException('You have an ongoing excercise. Please complete or abandon it before starting an exercise.');
        }

        // 3. Get the 3 weakest categories
        $weakestCategories = app(\App\Services\Contracts\ICategoryService::class)
            ->getWeakestCategories($userId);

        if ($weakestCategories->isEmpty()) {
            throw new \InvalidArgumentException('No categories found to generate exercise. Please complete some exams first.');
        }

        // 4. Get questions from weakest categories
        $questions = collect();
        
        // Determine distribution based on number of categories available
        $categoryCount = $weakestCategories->count();
        $distributions = [];
        
        if ($categoryCount == 1) {
            // 1 category: 100% (20 questions)
            $distributions = [20];
        } elseif ($categoryCount == 2) {
            // 2 categories: 50% each (10 questions each)
            $distributions = [10, 10];
        } else {
            // 3+ categories: 50%, 25%, 25% (10, 5, 5 questions)
            $distributions = [10, 5, 5];
        }

        $counter = 0;
        $categoriesToUse = min($categoryCount, 3);
        
        foreach ($weakestCategories->take($categoriesToUse) as $categoryData) {
            // Ensure categoryData is valid
            if (!is_array($categoryData) || !isset($categoryData['id'])) {
                \Log::error('Invalid category data', ['categoryData' => $categoryData, 'weakestCategories' => $weakestCategories->toArray()]);
                throw new \InvalidArgumentException('Invalid category data received. Please contact support.');
            }

            $categoryId = $categoryData['id'];
            $questionCount = $distributions[$counter];
            
            $categoryQuestions = \App\Models\Question::where('category_id', $categoryId)
                ->whereNull('deleted_at')
                ->inRandomOrder()
                ->take($questionCount)
                ->get();

            if ($categoryQuestions->count() < $questionCount) {
                throw new \InvalidArgumentException("Insufficient questions in category '{$categoryData['name']}'. Need {$questionCount} but found {$categoryQuestions->count()}.");
            }

            $questions = $questions->merge($categoryQuestions);
            $counter++;
        }

        // Sort questions by sequence
        $questions = $questions->sortBy('sequence');

        if ($questions->count() < 20) {
            throw new \InvalidArgumentException('Insufficient questions available for exercise. Need 20 questions but found ' . $questions->count() . '.');
        }

        // 5. Create StudentExam record with transaction
        try {
            return DB::transaction(function () use ($userId, $questions) {
                // Generate UUID for student exam
                $studentExamId = (string) Str::uuid();

                // Create StudentExam record with exam_id = null
                $studentExam = $this->studentExamRepository->create([
                    'id' => $studentExamId,
                    'user_id' => $userId,
                    'exam_id' => null,  // Exercise has no exam_id
                    'taken_start_date' => Carbon::now(),
                    'status' => StudentExamStatus::ON_GOING,
                ]);

                // 6. Create StudentAnswer records
                $studentAnswers = [];
                foreach ($questions as $question) {
                    $studentAnswers[] = [
                        'id' => (string) Str::uuid(),
                        'student_exam_id' => $studentExamId,
                        'question_id' => $question->id,
                        'answer_text' => null,
                        'result' => null,
                        'created_at' => Carbon::now(),
                    ];
                }

                // Bulk insert student answers for better performance
                StudentAnswer::insert($studentAnswers);

                // Reload the student exam with relationships
                // Load relationships without global scopes for exercises
                $studentExam->load([
                    'exam',
                    'user',
                    'studentAnswers' => function($query) {
                        $query->withoutGlobalScope('student_exam_has_exam')
                              ->with(['question.answers', 'question.translations', 'question.answers.translations']);
                    }
                ]);
                
                return $studentExam;
            });
        } catch (\Exception $e) {
            throw new \Exception('Failed to start exercise: ' . $e->getMessage());
        }
    }

    /**
     * Find a student exam by ID.
     *
     * @param string $id
     * @return StudentExam|null
     */
    public function findById(string $id): ?StudentExam
    {
        return $this->studentExamRepository->findById($id);
    }

    /**
     * Get student exam history for a specific exam.
     *
     * @param string $userId
     * @param int $examId
     * @return \Illuminate\Support\Collection
     */
    public function getStudentExamHistory(string $userId, int $examId): \Illuminate\Support\Collection
    {
        return $this->studentExamRepository->getStudentExamHistory($userId, $examId);
    }

    /**
     * {@inheritdoc}
     */
    public function getDashboardStatistics(string $userId): array
    {
        return $this->studentExamRepository->getDashboardStatistics($userId);
    }

    /**
     * {@inheritdoc}
     */
    public function getAchievements(string $userId): array
    {
        return $this->studentExamRepository->getAchievements($userId);
    }

    /**
     * Evaluate MULTIPLE_OPTION question type.
     * Answer text should be a single answer ID (string).
     *
     * @param Question $question
     * @param mixed $answerText
     * @return bool
     */
    private function evaluateMultipleOption($question, $answerText): bool
    {
        // Answer should be a single answer ID
        if (!is_string($answerText)) {
            return false;
        }

        // Find the answer and check if it's correct
        $answer = $question->answers->firstWhere('id', $answerText);

        return $answer && $answer->is_correct;
    }

    /**
     * Evaluate MULTIPLE_SELECT question type.
     * Answer text should be an array of answer IDs.
     * All selected answers must be correct AND all correct answers must be selected.
     *
     * @param Question $question
     * @param mixed $answerText
     * @return bool
     */
    private function evaluateMultipleSelect($question, $answerText): bool
    {
        // Answer should be an array of answer IDs
        if (!is_array($answerText)) {
            return false;
        }

        // Get all correct answer IDs for this question
        $correctAnswerIds = $question->answers
            ->filter(fn($answer) => $answer->is_correct)
            ->pluck('id')
            ->toArray();

        // Sort both arrays for comparison
        sort($answerText);
        sort($correctAnswerIds);

        // Check if submitted answers exactly match correct answers
        return $answerText === $correctAnswerIds;
    }

    /**
     * Evaluate DRAG_AND_DROP question type.
     * Answer text should be an object mapping answer IDs to drop zones.
     * Example: {"answer_id_1": "zone1", "answer_id_2": "zone2"}
     *
     * @param Question $question
     * @param mixed $answerText
     * @return bool
     */
    private function evaluateDragAndDrop($question, $answerText): bool
    {
        // Answer should be an object/array
        if (!is_array($answerText) && !is_object($answerText)) {
            return false;
        }

        // Convert to array if object
        $submittedAnswers = is_object($answerText)
            ? (array) $answerText
            : $answerText;

        // Check each submitted answer
        foreach ($submittedAnswers as $answerId => $submittedDropZone) {
            $answer = $question->answers->firstWhere('id', $answerId);

            if (!$answer) {
                return false;
            }

            // Parse answer_text JSON to get the correct drop_zone
            $answerData = json_decode($answer->answer_text, true);

            if (!$answerData || !isset($answerData['drop_zone'])) {
                return false;
            }

            // Compare drop zones (convert both to string for comparison)
            if ((string) $answerData['drop_zone'] !== (string) $submittedDropZone) {
                return false;
            }
        }

        // All submitted answers are in correct drop zones
        return true;
    }

    /**
     * Evaluate INPUT question type.
     * Answer text should be a string.
     *
     * @param Question $question
     * @param mixed $answerText
     * @return bool
     */
    private function evaluateInput($question, $answerText): bool
    {
        $correctAnswer = $question->answers->first();

        if (!$correctAnswer) {
            return false;
        }

        $correctAnswerText = json_decode($correctAnswer->answer_text);

        if ($correctAnswerText === null || !isset($correctAnswerText->text)) {
            return false;
        }

        return app(InputAnswerComparator::class)
            ->compare((string) $answerText, (string) $correctAnswerText->text);
    }


    /**
     * Submit a single answer for an ongoing student exam.
     *
     * This method ONLY stores the answer without evaluation to prevent cheating.
     * Answer correctness is evaluated only when the full exam is submitted.
     *
     * @param string $userId
     * @param string $studentExamId
     * @param string $questionId
     * @param mixed $answerText
     * @return StudentAnswer
     * @throws \InvalidArgumentException
     * @throws \Exception
     */
    public function submitAnswer(string $userId, string $studentExamId, string $questionId, $answerText): StudentAnswer
    {
        // 1. Find student exam and validate (including exercises with exam_id = null)
        $studentExam = $this->studentExamRepository->findById($studentExamId);

        if (!$studentExam) {
            throw new \InvalidArgumentException('Student exam not found.');
        }

        // 2. Verify ownership
        if ($studentExam->user_id !== $userId) {
            throw new \InvalidArgumentException('You do not have permission to submit answers for this exam.');
        }

        // 3. Check if exam is in ON_GOING status
        if ($studentExam->status !== StudentExamStatus::ON_GOING) {
            throw new \InvalidArgumentException('This exam has already been submitted or is not in progress.');
        }

        // 4. Find the student answer record for this question (including exercises)
        $studentAnswer = StudentAnswer::withoutGlobalScope('student_exam_has_exam')
            ->where('student_exam_id', $studentExamId)
            ->where('question_id', $questionId)
            ->first();

        if (!$studentAnswer) {
            throw new \InvalidArgumentException('Question not found in this exam.');
        }

        try {
            return DB::transaction(function () use ($studentAnswer, $answerText) {
                // 5. Update student answer with the submitted answer ONLY
                // DO NOT evaluate correctness to prevent cheating
                $studentAnswer->answer_text = is_array($answerText) || is_object($answerText)
                    ? json_encode($answerText)
                    : $answerText;
                // result remains null until exam is fully submitted
                $studentAnswer->created_at = Carbon::now();
                $studentAnswer->save();

                // 6. Reload without question answers to prevent exposing correct answers
                $studentAnswer->load(['question' => function($query) {
                    $query->with('translations')
                          ->select('id', 'question_text', 'type', 'image_url', 'video_url');
                }]);

                return $studentAnswer;
            });
        } catch (\Exception $e) {
            throw new \Exception('Failed to submit answer: ' . $e->getMessage());
        }
    }

    /**
     * Commit an exam by evaluating all submitted answers and calculating final score.
     * This method evaluates answers that were previously submitted via submitAnswer endpoint.
     *
     * @param string $userId
     * @param string $studentExamId
     * @return StudentExam
     * @throws \InvalidArgumentException
     * @throws \Exception
     */
    public function commitExam(string $userId, string $studentExamId): StudentExam
    {
        // 1. Find student exam and validate (including exercises with exam_id = null)
        $studentExam = $this->studentExamRepository->findById($studentExamId);

        if (!$studentExam) {
            throw new \InvalidArgumentException('Student exam not found.');
        }

        // 2. Verify ownership
        if ($studentExam->user_id !== $userId) {
            throw new \InvalidArgumentException('You do not have permission to commit this exam.');
        }

        // 3. Check if exam is in ON_GOING status
        if ($studentExam->status !== StudentExamStatus::ON_GOING) {
            throw new \InvalidArgumentException('This exam has already been submitted or is not in progress.');
        }

        // 4. Load exam with questions and answers for evaluation (including exercises)
        $studentExam->load([
            'exam',
            'studentAnswers' => function($query) {
                $query->withoutGlobalScope('student_exam_has_exam')
                      ->with(['question.answers', 'question.translations', 'question.answers.translations']);
            }
        ]);

        try {
            return DB::transaction(function () use ($studentExam, $studentExamId) {
                $correctCount = 0;
                $incorrectCount = 0;
                $totalQuestions = $studentExam->studentAnswers->count();

                // 5. Evaluate each student answer
                foreach ($studentExam->studentAnswers as $studentAnswer) {
                    $question = $studentAnswer->question;
                    $answerText = $studentAnswer->answer_text;

                    // Check if answer was submitted
                    if ($answerText === null || $answerText === '') {
                        // No answer provided - mark as incorrect
                        $studentAnswer->result = false;
                        $studentAnswer->save();
                        $incorrectCount++;
                        continue;
                    }

                    // Decode JSON if needed
                    $decodedAnswer = json_decode($answerText, true);
                    $answerValue = $decodedAnswer !== null ? $decodedAnswer : $answerText;

                    $isCorrect = false;

                    // 6. Calculate result based on question type
                    switch ($question->type) {
                        case 'MULTIPLE_OPTION':
                            $isCorrect = $this->evaluateMultipleOption($question, $answerValue);
                            break;

                        case 'MULTIPLE_SELECT':
                            $isCorrect = $this->evaluateMultipleSelect($question, $answerValue);
                            break;

                        case 'DRAG_AND_DROP':
                            $isCorrect = $this->evaluateDragAndDrop($question, $answerValue);
                            break;
                        case 'INPUT':
                            $isCorrect = $this->evaluateInput($question, $answerValue);
                            break;

                        default:
                            throw new \InvalidArgumentException("Unsupported question type: {$question->type}");
                    }

                    // 7. Update student answer with result
                    $studentAnswer->result = $isCorrect;
                    $studentAnswer->save();

                    // Count correct/incorrect
                    if ($isCorrect) {
                        $correctCount++;
                    } else {
                        $incorrectCount++;
                    }
                }

                // 8. Calculate score (percentage)
                $score = $totalQuestions > 0 ? ($correctCount / $totalQuestions) * 100 : 0;

                // 9. Determine pass/fail status (for exercises, use a default or skip this check)
                $passedMinimumScore = $studentExam->exam->passed_minimum_score ?? 0;
                if($studentExam->exam_id === null){
                    $passedMinimumScore = (int) \App\Models\Setting::where('key','exercise_passed_minimum_score')->first()->value ?? 70;
                }
                $status = $score >= $passedMinimumScore
                    ? StudentExamStatus::PASSED
                    : StudentExamStatus::FAILED;

                // 10. Calculate taken time duration
                $takenStartDate = $studentExam->taken_start_date;
                $takenEndDate = Carbon::now();
                $takenTimeDuration = $takenStartDate->diffInSeconds($takenEndDate);

                // 11. Update student exam with final results
                $this->studentExamRepository->update($studentExamId, [
                    'taken_end_date' => $takenEndDate,
                    'taken_time_duration' => $takenTimeDuration,
                    'correct_answer_count' => $correctCount,
                    'incorrect_answer_count' => $incorrectCount,
                    'score' => round($score, 2),
                    'status' => $status,
                ]);

                // 12. Reload and return with relationships
                return $this->studentExamRepository->findById($studentExamId);
            });
        } catch (\Exception $e) {
            throw new \Exception('Failed to finish exam: ' . $e->getMessage());
        }
    }

    /**
     * Get the result of a completed student exam.
     *
     * @param string $userId
     * @param string $studentExamId
     * @return StudentExam
     * @throws \InvalidArgumentException
     */
    public function getExamResult(string $userId, string $studentExamId): StudentExam
    {
        // 1. Find student exam and validate (including exercises with exam_id = null)
        $studentExam = $this->studentExamRepository->findById($studentExamId);

        if (!$studentExam) {
            throw new \InvalidArgumentException('Student exam not found.');
        }

        // 2. Verify ownership
        if ($studentExam->user_id !== $userId) {
            throw new \InvalidArgumentException('You do not have permission to view this exam result.');
        }

        // 3. Check if exam has been completed
        if ($studentExam->status === StudentExamStatus::ON_GOING) {
            throw new \InvalidArgumentException('This exam is still in progress. Please finish the exam first.');
        }

        // 4. Load exam with questions and answers for complete result (including exercises)
        $studentExam->load([
            'exam',
            'studentAnswers' => function($query) {
                $query->withoutGlobalScope('student_exam_has_exam')
                      ->with(['question.answers', 'question.translations', 'question.answers.translations']);
            }
        ]);

        return $studentExam;
    }

    /**
     * Get a specific student answer from a question of completed exam.
     *
     * @param string $userId
     * @param string $studentExamId
     * @param string $questionId
     * @return \App\Models\StudentAnswer
     * @throws \InvalidArgumentException
     */
    public function getQuestionResult(string $userId, string $studentExamId, string $questionId): StudentAnswer
    {
        // 1. Find student answer with relations
        $studentAnswer = $this->studentExamRepository->findStudentAnswerByExamAndQuestion(
            $studentExamId,
            $questionId
        );

        if (!$studentAnswer) {
            throw new \InvalidArgumentException('Student answer not found for this exam and question.');
        }

        // 2. Verify ownership via studentExam relationship
        if ($studentAnswer->studentExam->user_id !== $userId) {
            throw new \InvalidArgumentException('You do not have permission to view this answer.');
        }

        // 3. Check if exam has been completed (only PASSED or FAILED status allowed)
        if ($studentAnswer->studentExam->status === StudentExamStatus::ON_GOING) {
            throw new \InvalidArgumentException('This exam is still in progress. You can only view answers from completed exams (PASSED or FAILED).');
        }

        return $studentAnswer;
    }

    /**
     * {@inheritdoc}
     */
    public function calculateSuccessProbability(string $userId): array
    {
        // Get all completed exams (PASSED or FAILED)
        $completedExams = StudentExam::where('user_id', $userId)
            ->whereIn('status', [StudentExamStatus::PASSED->value, StudentExamStatus::FAILED->value])
            ->whereNotNull('score')
            ->orderBy('taken_end_date', 'desc')
            ->get();

        // If no completed exams, return minimal probability
        if ($completedExams->isEmpty()) {
            return [
                'success_probability' => 0.0,
                'average_score' => 0.0,
                'pass_rate' => 0.0,
                'recent_performance' => 0.0,
                'practice_consistency' => 0.0,
                'total_exams_taken' => 0,
                'passed_exams' => 0,
                'failed_exams' => 0,
                'study_streak_days' => 0,
            ];
        }

        // 1. Calculate Average Score (40% weight) - Based on highest score per unique exam
        $examScores = [];
        foreach ($completedExams as $exam) {
            if (!isset($examScores[$exam->exam_id]) || $exam->score > $examScores[$exam->exam_id]) {
                $examScores[$exam->exam_id] = (float) $exam->score;
            }
        }
        $averageScore = count($examScores) > 0 ? array_sum($examScores) / count($examScores) : 0.0;
        $averageScoreNormalized = $averageScore / 100.0; // Convert to 0-1 range

        // 2. Calculate Pass Rate (25% weight)
        $totalCompleted = $completedExams->count();
        $passedExams = $completedExams->where('status', StudentExamStatus::PASSED->value)->count();
        $failedExams = $completedExams->where('status', StudentExamStatus::FAILED->value)->count();
        $passRate = $totalCompleted > 0 ? ($passedExams / $totalCompleted) : 0.0;

        // 3. Calculate Recent Performance (20% weight) - Last 5 attempts
        $recentExams = $completedExams->take(5);
        $recentScores = $recentExams->pluck('score')->map(fn($score) => (float) $score);
        
        $recentPerformance = 0.0;
        if ($recentScores->count() > 0) {
            // Calculate trend: compare first half vs second half of recent exams
            $recentAverage = $recentScores->average();
            $recentPerformance = $recentAverage / 100.0;
            
            // Apply bonus if showing improvement trend
            if ($recentScores->count() >= 3) {
                $firstHalf = $recentScores->take((int)ceil($recentScores->count() / 2))->average();
                $secondHalf = $recentScores->skip((int)floor($recentScores->count() / 2))->average();
                
                if ($firstHalf > 0 && $secondHalf > $firstHalf) {
                    // Improvement bonus: up to 10%
                    $improvementRate = min(($secondHalf - $firstHalf) / $firstHalf, 0.10);
                    $recentPerformance = min($recentPerformance + $improvementRate, 1.0);
                }
            }
        }

        // 4. Calculate Practice Consistency (15% weight)
        $stats = $this->getDashboardStatistics($userId);
        $studyStreakDays = $stats['study_streak_days'];
        $uniqueExamsTaken = count($examScores);
        
        // Consistency score based on streak and exam count
        $streakScore = min($studyStreakDays / 30.0, 1.0); // Max score at 30 days streak
        $examFrequencyScore = min($uniqueExamsTaken / 10.0, 1.0); // Max score at 10 unique exams
        $practiceConsistency = ($streakScore * 0.6) + ($examFrequencyScore * 0.4);

        // 5. Calculate final weighted success probability
        $successProbability = (
            ($averageScoreNormalized * 0.40) +
            ($passRate * 0.25) +
            ($recentPerformance * 0.20) +
            ($practiceConsistency * 0.15)
        ) * 100.0;

        // Ensure probability is between 0-100
        $successProbability = max(0.0, min(100.0, $successProbability));

        return [
            'success_probability' => round($successProbability, 2),
            'average_score' => round($averageScore, 0),
            'pass_rate' => round($passRate * 100, 2),
            'recent_performance' => round($recentPerformance * 100, 2),
            'practice_consistency' => round($practiceConsistency * 100, 2),
            'total_exams_taken' => $totalCompleted,
            'passed_exams' => $passedExams,
            'failed_exams' => $failedExams,
            'study_streak_days' => $studyStreakDays,
        ];
    }
}
