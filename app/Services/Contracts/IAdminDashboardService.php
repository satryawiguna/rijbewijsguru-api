<?php

namespace App\Services\Contracts;

interface IAdminDashboardService
{
    /**
     * Get admin dashboard summary statistics.
     *
     * @return array
     */
    public function getSummaryStatistics(): array;

    /**
     * Get user growth data for the last 8 months.
     *
     * @return array
     */
    public function getUserGrowthData(): array;

    /**
     * Get exam attempts data for the last 8 days.
     *
     * @return array
     */
    public function getExamAttemptsData(): array;

    /**
     * Get pass/fail ratio statistics.
     *
     * @return array
     */
    public function getPassFailRatio(): array;

    // ──────────────────────────────────────────────
    // New User Report
    // ──────────────────────────────────────────────

    /**
     * Get new user report with date range filter and chart-ready data.
     *
     * @param string $startDate YYYY-MM-DD
     * @param string $endDate YYYY-MM-DD
     * @param string $groupBy day|week|month
     * @return array
     */
    public function getNewUserReport(string $startDate, string $endDate, string $groupBy = 'day'): array;

    /**
     * Export new user report as PDF.
     *
     * @param string $startDate YYYY-MM-DD
     * @param string $endDate YYYY-MM-DD
     * @param string $groupBy day|week|month
     * @return \Illuminate\Http\Response
     */
    public function exportNewUserReportPdf(string $startDate, string $endDate, string $groupBy = 'day'): string;

    // ──────────────────────────────────────────────
    // Revenue Report
    // ──────────────────────────────────────────────

    /**
     * Get revenue report with date range filter and chart-ready data.
     *
     * @param string $startDate YYYY-MM-DD
     * @param string $endDate YYYY-MM-DD
     * @param string $groupBy day|week|month
     * @return array
     */
    public function getRevenueReport(string $startDate, string $endDate, string $groupBy = 'month'): array;

    /**
     * Export revenue report as PDF.
     *
     * @param string $startDate YYYY-MM-DD
     * @param string $endDate YYYY-MM-DD
     * @param string $groupBy day|week|month
     * @return \Illuminate\Http\Response
     */
    public function exportRevenueReportPdf(string $startDate, string $endDate, string $groupBy = 'month'): string;
}
