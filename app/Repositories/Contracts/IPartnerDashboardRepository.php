<?php

namespace App\Repositories\Contracts;

interface IPartnerDashboardRepository
{
    /**
     * Get active students count for a partner.
     *
     * @param string $partnerId
     * @return int
     */
    public function getActiveStudentsCount(string $partnerId): int;

    /**
     * Get all students count for a partner (PENDING + ACTIVE).
     *
     * @param string $partnerId
     * @return int
     */
    public function getAllStudentsCount(string $partnerId): int;

    /**
     * Get active student IDs for a partner.
     *
     * @param string $partnerId
     * @return array
     */
    public function getActiveStudentIds(string $partnerId): array;

    /**
     * Get new students invited count in a date range.
     *
     * @param string $partnerId
     * @param \Carbon\Carbon $startDate
     * @param \Carbon\Carbon $endDate
     * @return int
     */
    public function getNewStudentsInvitedCount(string $partnerId, $startDate, $endDate): int;

    /**
     * Get exam statistics for student IDs in a date range.
     *
     * @param array $studentIds
     * @param \Carbon\Carbon|null $startDate
     * @param \Carbon\Carbon|null $endDate
     * @return array ['total' => int, 'passed' => int]
     */
    public function getExamStatistics(array $studentIds, $startDate = null, $endDate = null): array;

    /**
     * Get active students today count.
     *
     * @param array $studentIds
     * @return int
     */
    public function getActiveStudentsTodayCount(array $studentIds): int;

    /**
     * Get total practice questions answered.
     *
     * @param array $studentIds
     * @return int
     */
    public function getTotalQuestionsAnswered(array $studentIds): int;

    /**
     * Calculate longest study streak in days.
     *
     * @param array $studentIds
     * @return int
     */
    public function calculateLongestStreak(array $studentIds): int;

    /**
     * Get monthly exam breakdown for a time period.
     *
     * @param array $studentIds
     * @param \Carbon\Carbon $startDate
     * @param \Carbon\Carbon $endDate
     * @return array
     */
    public function getMonthlyBreakdown(array $studentIds, $startDate, $endDate): array;

    /**
     * Get most improved students based on score progression.
     *
     * @param string $partnerId
     * @param int $limit
     * @return array
     */
    public function getMostImprovedStudents(string $partnerId, int $limit = 3): array;

    /**
     * Get average success probability for all active students.
     *
     * @param array $studentIds
     * @return float
     */
    public function getAverageSuccessProbability(array $studentIds): float;
}
