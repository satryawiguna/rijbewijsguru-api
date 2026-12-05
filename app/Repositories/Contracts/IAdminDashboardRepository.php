<?php

namespace App\Repositories\Contracts;

interface IAdminDashboardRepository
{
    /**
     * Get total users count.
     *
     * @return int
     */
    public function getTotalUsers(): int;

    /**
     * Get total exams count.
     *
     * @return int
     */
    public function getTotalExams(): int;

    /**
     * Get total questions count.
     *
     * @return int
     */
    public function getTotalQuestions(): int;

    /**
     * Get active subscriptions count.
     *
     * @return int
     */
    public function getActiveSubscriptions(): int;

    /**
     * Get pending subscription requests count.
     *
     * @return int
     */
    public function getPendingSubscriptionRequests(): int;

    /**
     * Get users count from previous month.
     *
     * @return int
     */
    public function getPreviousMonthUsers(): int;

    /**
     * Get exams count from previous month.
     *
     * @return int
     */
    public function getPreviousMonthExams(): int;

    /**
     * Get questions count from previous month.
     *
     * @return int
     */
    public function getPreviousMonthQuestions(): int;

    /**
     * Get active subscriptions count from previous month.
     *
     * @return int
     */
    public function getPreviousMonthActiveSubscriptions(): int;

    /**
     * Get pending subscription requests count from previous month.
     *
     * @return int
     */
    public function getPreviousMonthPendingSubscriptionRequests(): int;

    /**
     * Get users count created in current month.
     *
     * @return int
     */
    public function getCurrentMonthUsers(): int;

    /**
     * Get exams count created in current month.
     *
     * @return int
     */
    public function getCurrentMonthExams(): int;

    /**
     * Get questions count created in current month.
     *
     * @return int
     */
    public function getCurrentMonthQuestions(): int;

    /**
     * Get active subscriptions count created in current month.
     *
     * @return int
     */
    public function getCurrentMonthActiveSubscriptions(): int;

    /**
     * Get pending subscription requests count created in current month.
     *
     * @return int
     */
    public function getCurrentMonthPendingSubscriptionRequests(): int;

    /**
     * Get user registrations grouped by month.
     *
     * @param int $months
     * @return \Illuminate\Support\Collection
     */
    public function getUserGrowthByMonth(int $months): \Illuminate\Support\Collection;

    /**
     * Get exam attempts grouped by date.
     *
     * @param int $days
     * @return \Illuminate\Support\Collection
     */
    public function getExamAttemptsByDate(int $days): \Illuminate\Support\Collection;

    /**
     * Get passed exams count.
     *
     * @return int
     */
    public function getPassedExamsCount(): int;

    /**
     * Get failed exams count.
     *
     * @return int
     */
    public function getFailedExamsCount(): int;

    // ──────────────────────────────────────────────
    // New User Report
    // ──────────────────────────────────────────────

    /**
     * Get new user registrations grouped by date range.
     *
     * @param string $startDate
     * @param string $endDate
     * @param string $groupBy day|week|month
     * @return \Illuminate\Support\Collection
     */
    public function getNewUsersByDateRange(string $startDate, string $endDate, string $groupBy): \Illuminate\Support\Collection;

    /**
     * Get new user registrations with role breakdown grouped by date range.
     *
     * @param string $startDate
     * @param string $endDate
     * @param string $groupBy day|week|month
     * @return \Illuminate\Support\Collection
     */
    public function getNewUserRoleBreakdown(string $startDate, string $endDate, string $groupBy): \Illuminate\Support\Collection;

    // ──────────────────────────────────────────────
    // Revenue Report
    // ──────────────────────────────────────────────

    /**
     * Get revenue (sum of payments) grouped by date range.
     * Joins: payments → invoices → subscriptions → plans.
     *
     * @param string $startDate
     * @param string $endDate
     * @param string $groupBy day|week|month
     * @return \Illuminate\Support\Collection
     */
    public function getRevenueByDateRange(string $startDate, string $endDate, string $groupBy): \Illuminate\Support\Collection;

    /**
     * Get revenue grouped by date range and payment method (STRIPE/MOLLIE).
     *
     * @param string $startDate
     * @param string $endDate
     * @param string $groupBy day|week|month
     * @return \Illuminate\Support\Collection
     */
    public function getRevenueByPaymentMethod(string $startDate, string $endDate, string $groupBy): \Illuminate\Support\Collection;

    /**
     * Get revenue grouped by date range and plan type (B2C/B2B).
     *
     * @param string $startDate
     * @param string $endDate
     * @param string $groupBy day|week|month
     * @return \Illuminate\Support\Collection
     */
    public function getRevenueByPlanType(string $startDate, string $endDate, string $groupBy): \Illuminate\Support\Collection;

    /**
     * Get invoice summary (total invoiced, outstanding) for a date range.
     *
     * @param string $startDate
     * @param string $endDate
     * @return array{total_invoiced: float, outstanding: float, outstanding_count: int}
     */
    public function getInvoiceSummary(string $startDate, string $endDate): array;

    /**
     * Get revenue grouped by date range with plan type totals for chart datasets.
     *
     * @param string $startDate
     * @param string $endDate
     * @param string $groupBy day|week|month
     * @return \Illuminate\Support\Collection
     */
    public function getRevenueByDateRangeForChart(string $startDate, string $endDate, string $groupBy): \Illuminate\Support\Collection;
}
