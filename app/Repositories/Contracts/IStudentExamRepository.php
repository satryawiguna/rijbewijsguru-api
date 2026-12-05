<?php

namespace App\Repositories\Contracts;

use App\Models\StudentExam;
use Illuminate\Support\Collection;

interface IStudentExamRepository
{
    /**
     * Find a student exam by ID.
     *
     * @param string $id
     * @return StudentExam|null
     */
    public function findById(string $id): ?StudentExam;

    /**
     * Create a new student exam.
     *
     * @param array $data
     * @return StudentExam
     */
    public function create(array $data): StudentExam;

    /**
     * Update an existing student exam.
     *
     * @param string $id
     * @param array $data
     * @return bool
     */
    public function update(string $id, array $data): bool;

    /**
     * Find ongoing student exam for a user and exam.
     *
     * @param string $userId
     * @param ?int $examId
     * @return StudentExam|null
     */
    public function findOngoingExam(string $userId, ?int $examId = null): ?StudentExam;
    /**
     * Find ongoing student exam for a user and exam.
     *
     * @param string $userId
     * @param ?int $examId
     * @return StudentExam|null
     */
    public function findOngoingExercise(string $userId, ?int $examId = null): ?StudentExam;

    /**
     * Check if user has completed previous exams in sequence.
     *
     * @param string $userId
     * @param int $categoryId
     * @param int $sequence
     * @return bool
     */
    public function hasPreviousExamsPassed(string $userId, int $categoryId, int $sequence): bool;

    /**
     * Check if user has taken (attempted) all previous exams in sequence.
     * Returns true if all exams with lower sequence in same category have been taken.
     *
     * @param string $userId
     * @param $categoryId
     * @param int $sequence
     * @return bool
     */
    public function hasPreviousExamsTaken(string $userId, $categoryId, int $sequence): bool;

    /**
     * Get all student exams for a user and exam.
     *
     * @param string $userId
     * @param int $examId
     * @return Collection
     */
    public function getStudentExamHistory(string $userId, int $examId): Collection;

    /**
     * Check if student has any passed exam for specific exam ID.
     *
     * @param string $userId
     * @param int $examId
     * @return bool
     */
    public function hasPassedExam(string $userId, int $examId): bool;

    /**
     * Get exam IDs that currently have an ON GOING attempt for the given user.
     *
     * @param string $userId
     * @param array<int> $examIds
     * @return \Illuminate\Support\Collection<int,int> exam IDs
     */
    public function getOngoingExamIds(string $userId, array $examIds): Collection;

    /**
     * Get exam IDs that have at least one PASSED attempt for the given user.
     *
     * @param string $userId
     * @param array<int> $examIds
     * @return \Illuminate\Support\Collection<int,int> exam IDs
     */
    public function getPassedExamIds(string $userId, array $examIds): Collection;

    /**
     * Get exam IDs that have at least one FAILED attempt for the given user.
     *
     * @param string $userId
     * @param array<int> $examIds
     * @return \Illuminate\Support\Collection<int,int> exam IDs
     */
    public function getFailedExamIds(string $userId, array $examIds): Collection;

    /**
     * Get dashboard statistics for a student.
     * - total_exams: count of unique exams the student has taken (distinct exam_id)
     * - passed_exams: count of unique exams with at least one PASSED attempt
     * - average_score: average of the highest score per exam (null -> 0 when no scores)
     * - study_streak_days: longest consecutive daily streak the student has taken exams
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
     * Get the next available exam for a user.
     * Next exam is the lowest sequence exam where all previous sequence exams
     * have been taken (status PASSED or FAILED).
     *
     * @param string $userId
     * @return \App\Models\Exam|null
     */
    public function getNextAvailableExam(string $userId): ?\App\Models\Exam;

    /**
     * Find a specific student answer by student exam ID and question ID.
     *
     * @param string $studentExamId
     * @param string $questionId
     * @return \App\Models\StudentAnswer|null
     */
    public function findStudentAnswerByExamAndQuestion(string $studentExamId, string $questionId): ?\App\Models\StudentAnswer;

    /**
     * Get student exam statistics for partner students.
     * Returns total exams taken, passed exams, and last exam taken date.
     *
     * @param string $userId
     * @return array{total_exams_taken:int,passed_exams:int,last_exam_taken_date:string|null}
     */
    public function getStudentExamStats(string $userId): array;

    /**
     * Get exam statistics for multiple students in a single query.
     * Returns an array keyed by user_id with stats per student.
     *
     * @param string[] $userIds
     * @return array<string, array{total_exams_taken:int,passed_count:int,success_rate_percent:int,last_exam_taken_date:string|null}>
     */
    public function getBulkExamStats(array $userIds): array;
}
