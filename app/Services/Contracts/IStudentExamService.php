<?php

namespace App\Services\Contracts;

use App\Models\StudentExam;

interface IStudentExamService
{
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
    public function startExam(string $userId, int $examId): StudentExam;

    /**
     * Start a new exercise for a student based on their weakest categories.
     * Validates:
     * - Student has active subscription
     * - No ongoing exam (exam_id is not null and status is ON_GOING)
     * - If there's already an ongoing exercise (exam_id is null), return that exercise
     *
     * Creates:
     * - StudentExam record with exam_id = null and status = 'ON GOING'
     * - StudentAnswer records for 20 questions from weakest categories:
     *   * 10 questions (50%) from 1st weakest category
     *   * 5 questions (25%) from 2nd weakest category
     *   * 5 questions (25%) from 3rd weakest category
     *
     * @param string $userId
     * @return StudentExam
     * @throws \InvalidArgumentException
     * @throws \Exception
     */
    public function startExercise(string $userId): StudentExam;


    /**
     * Find a student exam by ID.
     *
     * @param string $id
     * @return StudentExam|null
     */
    public function findById(string $id): ?StudentExam;

    /**
     * Get student exam history for a specific exam.
     *
     * @param string $userId
     * @param int $examId
     * @return \Illuminate\Support\Collection
     */
    public function getStudentExamHistory(string $userId, int $examId): \Illuminate\Support\Collection;

    /**
     * Get dashboard statistics for a student.
     *
     * @param string $userId
     * @return array{total_exams:int,passed_exams:int,average_score:float,study_streak_days:int}
     */
    public function getDashboardStatistics(string $userId): array;

    /**
     * Get achievements for a student with unlocked status, icons, and colors.
     *
     * @param string $userId
     * @return array Array of achievements with title, description, icon, color, and unlocked status
     */
    public function getAchievements(string $userId): array;

    /**
     * Submit a single answer for an ongoing student exam.
     *
     * Validates:
     * - Student exam exists and belongs to user
     * - Student exam is in ON_GOING status
     * - Question exists in the exam
     *
     * Processes:
     * - Updates student_answer record with answer_text only
     * - Does NOT evaluate answer correctness (to prevent cheating)
     * - Evaluation happens only when exam is fully submitted
     *
     * @param string $userId
     * @param string $studentExamId
     * @param string $questionId
     * @param mixed $answerText The answer value (string, array, or object depending on question type)
     * @return \App\Models\StudentAnswer
     * @throws \InvalidArgumentException
     * @throws \Exception
     */
    public function submitAnswer(string $userId, string $studentExamId, string $questionId, $answerText): \App\Models\StudentAnswer;

    /**
     * Commit an exam by evaluating all submitted answers and calculating final score.
     *
     * Validates:
     * - Student exam exists and belongs to user
     * - Student exam is in ON_GOING status
     *
     * Processes:
     * - Evaluates all student_answers based on question types
     * - Updates each student_answer with correctness result
     * - Calculates total score (percentage)
     * - Updates student_exam with final score, time duration, and status (PASSED/FAILED)
     *
     * @param string $userId
     * @param string $studentExamId
     * @return StudentExam
     * @throws \InvalidArgumentException
     * @throws \Exception
     */
    public function commitExam(string $userId, string $studentExamId): StudentExam;

    /**
     * Get the result of a completed student exam.
     *
     * Validates:
     * - Student exam exists and belongs to user
     * - Student exam has been completed (status is PASSED or FAILED)
     *
     * Returns:
     * - Complete exam result with all questions, answers, and correctness
     *
     * @param string $userId
     * @param string $studentExamId
     * @return StudentExam
     * @throws \InvalidArgumentException
     */
    public function getExamResult(string $userId, string $studentExamId): StudentExam;

    /**
     * Get a specific student answer from a question of completed exam.
     *
     * Validates:
     * - Student exam exists and belongs to user
     * - Student exam has been completed (status is PASSED or FAILED, not ON GOING)
     * - Student answer exists for the given question in the student exam
     *
     * Returns:
     * - Student answer with question details and correct answers (like in exam result)
     *
     * @param string $userId
     * @param string $studentExamId
     * @param string $questionId
     * @return \App\Models\StudentAnswer
     * @throws \InvalidArgumentException
     */
    public function getQuestionResult(string $userId, string $studentExamId, string $questionId): \App\Models\StudentAnswer;

    /**
     * Calculate the success probability for a student based on their exam performance.
     *
     * The calculation uses a weighted formula:
     * - Average Score (40%): Based on highest scores from each unique exam
     * - Pass Rate (25%): Ratio of passed exams to total completed exams
     * - Recent Performance (20%): Performance trend in the last 5 exam attempts
     * - Practice Consistency (15%): Based on study streak and exam frequency
     *
     * Returns a percentage value between 0-100 indicating the probability
     * that the student will succeed in their next exam.
     *
     * @param string $userId
     * @return array{
     *     success_probability: float,
     *     average_score: float,
     *     pass_rate: float,
     *     recent_performance: float,
     *     practice_consistency: float,
     *     total_exams_taken: int,
     *     passed_exams: int,
     *     failed_exams: int,
     *     study_streak_days: int
     * }
     */
    public function calculateSuccessProbability(string $userId): array;
}
