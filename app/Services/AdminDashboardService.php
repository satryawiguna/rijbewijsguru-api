<?php

namespace App\Services;

use App\Services\Contracts\IAdminDashboardService;
use App\Services\Contracts\IPdfExportService;
use App\Repositories\Contracts\IAdminDashboardRepository;
use Carbon\Carbon;

class AdminDashboardService implements IAdminDashboardService
{
    protected IAdminDashboardRepository $adminDashboardRepository;
    protected IPdfExportService $pdfExportService;

    public function __construct(
        IAdminDashboardRepository $adminDashboardRepository,
        IPdfExportService $pdfExportService
    ) {
        $this->adminDashboardRepository = $adminDashboardRepository;
        $this->pdfExportService = $pdfExportService;
    }

    /**
     * Get admin dashboard summary statistics.
     *
     * @return array
     */
    public function getSummaryStatistics(): array
    {
        $totalUsers = $this->adminDashboardRepository->getTotalUsers();
        $totalExams = $this->adminDashboardRepository->getTotalExams();
        $totalQuestions = $this->adminDashboardRepository->getTotalQuestions();
        $activeSubscriptions = $this->adminDashboardRepository->getActiveSubscriptions();
        $pendingSubscriptionRequests = $this->adminDashboardRepository->getPendingSubscriptionRequests();

        // Get previous month total data
        $previousMonthUsers = $this->adminDashboardRepository->getPreviousMonthUsers();
        $previousMonthExams = $this->adminDashboardRepository->getPreviousMonthExams();
        $previousMonthQuestions = $this->adminDashboardRepository->getPreviousMonthQuestions();
        $previousMonthActiveSubscriptions = $this->adminDashboardRepository->getPreviousMonthActiveSubscriptions();
        $previousMonthPendingRequests = $this->adminDashboardRepository->getPreviousMonthPendingSubscriptionRequests();

        // Get current month growth data
        $currentMonthUsers = $this->adminDashboardRepository->getCurrentMonthUsers();
        $currentMonthExams = $this->adminDashboardRepository->getCurrentMonthExams();
        $currentMonthQuestions = $this->adminDashboardRepository->getCurrentMonthQuestions();
        $currentMonthActiveSubscriptions = $this->adminDashboardRepository->getCurrentMonthActiveSubscriptions();
        $currentMonthPendingRequests = $this->adminDashboardRepository->getCurrentMonthPendingSubscriptionRequests();

        // Calculate percentages: current month growth relative to previous month total
        $userGrowthPercentage = $previousMonthUsers > 0 
            ? ($currentMonthUsers / $previousMonthUsers) * 100 
            : 0;

        $examGrowthPercentage = $previousMonthExams > 0 
            ? ($currentMonthExams / $previousMonthExams) * 100 
            : 0;

        $questionGrowthPercentage = $previousMonthQuestions > 0 
            ? ($currentMonthQuestions / $previousMonthQuestions) * 100 
            : 0;

        $subscriptionGrowthPercentage = $previousMonthActiveSubscriptions > 0 
            ? ($currentMonthActiveSubscriptions / $previousMonthActiveSubscriptions) * 100 
            : 0;

        $pendingRequestsGrowthPercentage = $previousMonthPendingRequests > 0 
            ? ($currentMonthPendingRequests / $previousMonthPendingRequests) * 100 
            : 0;

        return [
            'total_users' => [
                'value' => $totalUsers,
                'percentage' => round($userGrowthPercentage, 1)
            ],
            'total_exams' => [
                'value' => $totalExams,
                'percentage' => round($examGrowthPercentage, 1)
            ],
            'total_questions' => [
                'value' => $totalQuestions,
                'percentage' => round($questionGrowthPercentage, 1)
            ],
            'active_subscriptions' => [
                'value' => $activeSubscriptions,
                'percentage' => round($subscriptionGrowthPercentage, 1)
            ],
            'pending_subscription_requests' => [
                'value' => $pendingSubscriptionRequests,
                'percentage' => round($pendingRequestsGrowthPercentage, 1)
            ]
        ];
    }

    /**
     * Get user growth data for the last 8 months.
     *
     * @return array
     */
    public function getUserGrowthData(): array
    {
        $months = 8;
        $rawData = $this->adminDashboardRepository->getUserGrowthByMonth($months);
        
        // Create a complete array of last 8 months with counts
        $data = [];
        $currentDate = Carbon::now();
        
        for ($i = $months - 1; $i >= 0; $i--) {
            $monthDate = $currentDate->copy()->subMonths($i);
            $monthKey = $monthDate->format('Y-m');
            $monthLabel = $monthDate->locale('nl')->translatedFormat('M'); // Jan, Feb, Mrt, etc.
            
            // Find count for this month
            $monthData = $rawData->firstWhere('month', $monthKey);
            $count = $monthData ? $monthData->count : 0;
            
            $data[] = [
                'month' => $monthKey,
                'month_label' => $monthLabel,
                'count' => $count
            ];
        }

        return $data;
    }

    /**
     * Get exam attempts data for the last 8 days.
     *
     * @return array
     */
    public function getExamAttemptsData(): array
    {
        $days = 8;
        $rawData = $this->adminDashboardRepository->getExamAttemptsByDate($days);
        
        // Create a complete array of last 8 days with counts
        $data = [];
        $currentDate = Carbon::now();
        
        for ($i = $days - 1; $i >= 0; $i--) {
            $dayDate = $currentDate->copy()->subDays($i);
            $dateKey = $dayDate->format('Y-m-d');
            $dayLabel = $dayDate->locale('nl')->translatedFormat('D'); // Ma, Di, Wo, etc.
            
            // Find count for this day
            $dayData = $rawData->firstWhere('date', $dateKey);
            $count = $dayData ? $dayData->count : 0;
            
            $data[] = [
                'date' => $dateKey,
                'day_label' => $dayLabel,
                'count' => $count
            ];
        }

        return $data;
    }

    /**
     * Get pass/fail ratio statistics.
     *
     * @return array
     */
    public function getPassFailRatio(): array
    {
        $passCount = $this->adminDashboardRepository->getPassedExamsCount();
        $failCount = $this->adminDashboardRepository->getFailedExamsCount();
        $totalAttempts = $passCount + $failCount;
        
        $passPercentage = $totalAttempts > 0 
            ? round(($passCount / $totalAttempts) * 100, 0) 
            : 0;
        $failPercentage = $totalAttempts > 0 
            ? round(($failCount / $totalAttempts) * 100, 0) 
            : 0;

        return [
            'pass' => $passPercentage,
            'fail' => $failPercentage,
            'pass_count' => $passCount,
            'fail_count' => $failCount
        ];
    }

    // ──────────────────────────────────────────────
    // New User Report
    // ──────────────────────────────────────────────

    /**
     * Get new user report with date range filter and chart-ready data.
     *
     * @param string $startDate
     * @param string $endDate
     * @param string $groupBy
     * @return array
     */
    public function getNewUserReport(string $startDate, string $endDate, string $groupBy = 'day'): array
    {
        // Fetch raw data
        $rawData = $this->adminDashboardRepository->getNewUsersByDateRange($startDate, $endDate, $groupBy);
        $roleBreakdown = $this->adminDashboardRepository->getNewUserRoleBreakdown($startDate, $endDate, $groupBy);

        // Generate complete date range
        $periods = $this->generateDatePeriods($startDate, $endDate, $groupBy);

        // Build breakdown with zero-fill
        $breakdown = [];
        $totalNewUsers = 0;
        $peakDay = null;
        $peakCount = 0;

        foreach ($periods as $period) {
            $dateKey = $period['key'];
            $entry = $rawData->firstWhere('date', $dateKey);
            $count = $entry ? (int) $entry->count : 0;
            $totalNewUsers += $count;

            if ($count > $peakCount) {
                $peakCount = $count;
                $peakDay = $dateKey;
            }

            // Build role counts for this period
            $roleCounts = [];
            $roleEntries = $roleBreakdown->where('date', $dateKey);
            foreach ($roleEntries as $re) {
                $roleName = $re->role_name ?? 'unassigned';
                $roleCounts[$roleName] = (int) $re->count;
            }

            $breakdown[] = [
                'date' => $dateKey,
                'label' => $period['label'],
                'count' => $count,
                'role_counts' => $roleCounts,
            ];
        }

        $numPeriods = count($periods) > 0 ? count($periods) : 1;
        $avgDaily = round($totalNewUsers / $numPeriods, 1);

        // Build chart datasets
        $labels = array_column($breakdown, 'label');
        $totalData = array_column($breakdown, 'count');

        // Collect all unique role names
        $allRoles = [];
        foreach ($breakdown as $b) {
            foreach ($b['role_counts'] as $role => $count) {
                $allRoles[$role] = true;
            }
        }
        $allRoles = array_keys($allRoles);
        sort($allRoles);

        $chartColors = ['#21AFE3', '#06C459', '#f59e0b', '#8b5cf6', '#ef4444', '#ec4899'];

        $datasets = [
            [
                'label' => 'Total',
                'data' => $totalData,
                'backgroundColor' => $chartColors[0],
            ],
        ];

        foreach ($allRoles as $i => $role) {
            $roleData = array_map(fn($b) => $b['role_counts'][$role] ?? 0, $breakdown);
            $datasets[] = [
                'label' => ucfirst($role),
                'data' => $roleData,
                'backgroundColor' => $chartColors[($i + 1) % count($chartColors)],
            ];
        }

        return [
            'summary' => [
                'total_new_users' => $totalNewUsers,
                'avg_daily' => $avgDaily,
                'peak_day' => $peakDay,
                'peak_count' => $peakCount,
            ],
            'period' => [
                'start_date' => $startDate,
                'end_date' => $endDate,
            ],
            'chart_data' => [
                'labels' => $labels,
                'datasets' => $datasets,
            ],
            'breakdown' => $breakdown,
        ];
    }

    /**
     * Export new user report as PDF.
     *
     * @param string $startDate
     * @param string $endDate
     * @param string $groupBy
     * @return string
     */
    public function exportNewUserReportPdf(string $startDate, string $endDate, string $groupBy = 'day'): string
    {
        $data = $this->getNewUserReport($startDate, $endDate, $groupBy);

        return $this->pdfExportService->generateAndSave(
            'pdf.new-users-report',
            [
                'report' => $data,
                'startDate' => $startDate,
                'endDate' => $endDate,
                'groupBy' => $groupBy,
                'generatedAt' => now()->format('d-m-Y H:i'),
            ],
            'nieuwe-gebruikers-' . $startDate . '-tot-' . $endDate . '.pdf',
            'a4',
            'landscape'
        );
    }

    // ──────────────────────────────────────────────
    // Revenue Report
    // ──────────────────────────────────────────────

    /**
     * Get revenue report with date range filter and chart-ready data.
     *
     * @param string $startDate
     * @param string $endDate
     * @param string $groupBy
     * @return array
     */
    public function getRevenueReport(string $startDate, string $endDate, string $groupBy = 'month'): array
    {
        // Fetch raw financial data
        $revenueData = $this->adminDashboardRepository->getRevenueByDateRange($startDate, $endDate, $groupBy);
        $methodData = $this->adminDashboardRepository->getRevenueByPaymentMethod($startDate, $endDate, $groupBy);
        $planTypeData = $this->adminDashboardRepository->getRevenueByPlanType($startDate, $endDate, $groupBy);
        $chartData = $this->adminDashboardRepository->getRevenueByDateRangeForChart($startDate, $endDate, $groupBy);
        $invoiceSummary = $this->adminDashboardRepository->getInvoiceSummary($startDate, $endDate);

        // Generate complete date range
        $periods = $this->generateDatePeriods($startDate, $endDate, $groupBy);

        // Build breakdown with zero-fill
        $breakdown = [];
        $totalRevenue = 0;
        $totalPayments = 0;
        $topRevenueMonth = null;
        $topRevenueAmount = 0;

        foreach ($periods as $period) {
            $dateKey = $period['key'];
            $entry = $revenueData->firstWhere('date', $dateKey);
            $revenue = $entry ? (float) $entry->revenue : 0;
            $paymentCount = $entry ? (int) $entry->payment_count : 0;
            $totalRevenue += $revenue;
            $totalPayments += $paymentCount;

            if ($revenue > $topRevenueAmount) {
                $topRevenueAmount = $revenue;
                $topRevenueMonth = $dateKey;
            }

            // By payment method
            $methods = [];
            $methodEntries = $methodData->where('date', $dateKey);
            foreach ($methodEntries as $me) {
                $methods[$me->method] = (float) $me->revenue;
            }

            // By plan type
            $planTypes = [];
            $planTypeEntries = $planTypeData->where('date', $dateKey);
            foreach ($planTypeEntries as $pe) {
                $planTypes[$pe->plan_type] = (float) $pe->revenue;
            }

            $breakdown[] = [
                'date' => $dateKey,
                'label' => $period['label'],
                'revenue' => round($revenue, 2),
                'payment_count' => $paymentCount,
                'by_method' => $methods,
                'by_plan_type' => $planTypes,
            ];
        }

        $avgPayment = $totalPayments > 0 ? round($totalRevenue / $totalPayments, 2) : 0;

        // Build chart datasets
        $labels = array_column($breakdown, 'label');
        $revenueDataArr = array_map(fn($b) => $b['revenue'], $breakdown);

        // Chart: total revenue over time
        $chart = [
            'labels' => $labels,
            'datasets' => [
                [
                    'label' => 'Total Revenue',
                    'data' => $revenueDataArr,
                    'backgroundColor' => '#21AFE3',
                    'type' => 'bar',
                ],
            ],
        ];

        // Add B2C / B2B datasets if available from chart data
        $b2cData = [];
        $b2bData = [];
        foreach ($periods as $period) {
            $dateKey = $period['key'];
            $ce = $chartData->firstWhere('date', $dateKey);
            $b2cData[] = $ce ? (float) $ce->b2c_revenue : 0;
            $b2bData[] = $ce ? (float) $ce->b2b_revenue : 0;
        }

        $chart['datasets'][] = [
            'label' => 'B2C Revenue',
            'data' => $b2cData,
            'backgroundColor' => '#06C459',
            'type' => 'bar',
        ];
        $chart['datasets'][] = [
            'label' => 'B2B Revenue',
            'data' => $b2bData,
            'backgroundColor' => '#f59e0b',
            'type' => 'bar',
        ];

        // Payment method pie chart
        $stripeTotal = (float) $methodData->where('method', 'STRIPE')->sum('revenue');
        $mollieTotal = (float) $methodData->where('method', 'MOLLIE')->sum('revenue');
        $paymentMethodChart = [
            'labels' => ['Stripe', 'Mollie'],
            'datasets' => [
                [
                    'label' => 'Revenue by Method',
                    'data' => [round($stripeTotal, 2), round($mollieTotal, 2)],
                    'backgroundColor' => ['#21AFE3', '#8b5cf6'],
                ],
            ],
        ];

        return [
            'summary' => [
                'total_revenue' => round($totalRevenue, 2),
                'total_payments' => $totalPayments,
                'average_payment' => $avgPayment,
                'total_invoiced' => round($invoiceSummary['total_invoiced'], 2),
                'outstanding' => round($invoiceSummary['outstanding'], 2),
                'outstanding_count' => $invoiceSummary['outstanding_count'],
                'top_revenue_month' => $topRevenueMonth
                    ? ['month' => $topRevenueMonth, 'amount' => round($topRevenueAmount, 2)]
                    : null,
            ],
            'period' => [
                'start_date' => $startDate,
                'end_date' => $endDate,
            ],
            'chart_data' => $chart,
            'payment_method_chart' => $paymentMethodChart,
            'breakdown' => $breakdown,
        ];
    }

    /**
     * Export revenue report as PDF.
     *
     * @param string $startDate
     * @param string $endDate
     * @param string $groupBy
     * @return string
     */
    public function exportRevenueReportPdf(string $startDate, string $endDate, string $groupBy = 'month'): string
    {
        $data = $this->getRevenueReport($startDate, $endDate, $groupBy);

        return $this->pdfExportService->generateAndSave(
            'pdf.revenue-report',
            [
                'report' => $data,
                'startDate' => $startDate,
                'endDate' => $endDate,
                'groupBy' => $groupBy,
                'generatedAt' => now()->format('d-m-Y H:i'),
            ],
            'omzetrapport-' . $startDate . '-tot-' . $endDate . '.pdf',
            'a4',
            'landscape'
        );
    }

    // ──────────────────────────────────────────────
    // Helpers
    // ──────────────────────────────────────────────

    /**
     * Generate an array of date periods between start and end date.
     * Fills gaps with zero-value entries for chart completeness.
     *
     * @param string $startDate
     * @param string $endDate
     * @param string $groupBy
     * @return array
     */
    private function generateDatePeriods(string $startDate, string $endDate, string $groupBy): array
    {
        $periods = [];
        $start = Carbon::parse($startDate);
        $end = Carbon::parse($endDate);

        if ($groupBy === 'month') {
            // Iterate by month
            $current = $start->copy()->startOfMonth();
            while ($current->lte($end)) {
                $periods[] = [
                    'key' => $current->format('Y-m'),
                    'label' => $current->locale('nl')->translatedFormat('M Y'),
                ];
                $current->addMonth();
            }
        } elseif ($groupBy === 'week') {
            // Iterate by ISO week
            $current = $start->copy()->startOfWeek();
            while ($current->lte($end)) {
                $periods[] = [
                    'key' => $current->format('Y-\WW'),
                    'label' => 'Week ' . $current->weekOfYear . ' ' . $current->format('Y'),
                ];
                $current->addWeek();
            }
        } else {
            // Daily
            $current = $start->copy();
            while ($current->lte($end)) {
                $periods[] = [
                    'key' => $current->format('Y-m-d'),
                    'label' => $current->locale('nl')->translatedFormat('d M'),
                ];
                $current->addDay();
            }
        }

        return $periods;
    }
}
