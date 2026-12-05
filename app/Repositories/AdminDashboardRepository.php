<?php

namespace App\Repositories;

use App\Repositories\Contracts\IAdminDashboardRepository;
use App\Models\User;
use App\Models\Exam;
use App\Models\Question;
use App\Models\Subscription;
use App\Models\CustomSubscriptionRequest;
use App\Models\StudentExam;
use App\Models\Payment;
use App\Models\Invoice;
use App\Models\Plan;
use App\Enums\StudentExamStatus;
use Carbon\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class AdminDashboardRepository implements IAdminDashboardRepository
{
    /**
     * Get total users count.
     *
     * @return int
     */
    public function getTotalUsers(): int
    {
        return User::count();
    }

    /**
     * Get total exams count.
     *
     * @return int
     */
    public function getTotalExams(): int
    {
        return Exam::count();
    }

    /**
     * Get total questions count.
     *
     * @return int
     */
    public function getTotalQuestions(): int
    {
        return Question::count();
    }

    /**
     * Get active subscriptions count.
     *
     * @return int
     */
    public function getActiveSubscriptions(): int
    {
        return Subscription::where('status', 'active')->count();
    }

    /**
     * Get pending subscription requests count.
     *
     * @return int
     */
    public function getPendingSubscriptionRequests(): int
    {
        return CustomSubscriptionRequest::where('status', 'pending')->count();
    }

    /**
     * Get users count from previous month.
     *
     * @return int
     */
    public function getPreviousMonthUsers(): int
    {
        return User::where('created_at', '<', Carbon::now()->subMonth())->count();
    }

    /**
     * Get exams count from previous month.
     *
     * @return int
     */
    public function getPreviousMonthExams(): int
    {
        return Exam::where('created_at', '<', Carbon::now()->subMonth())->count();
    }

    /**
     * Get questions count from previous month.
     *
     * @return int
     */
    public function getPreviousMonthQuestions(): int
    {
        return Question::where('created_at', '<', Carbon::now()->subMonth())->count();
    }

    /**
     * Get active subscriptions count from previous month.
     *
     * @return int
     */
    public function getPreviousMonthActiveSubscriptions(): int
    {
        return Subscription::where('status', 'active')
            ->where('created_at', '<', Carbon::now()->subMonth())
            ->count();
    }

    /**
     * Get pending subscription requests count from previous month.
     *
     * @return int
     */
    public function getPreviousMonthPendingSubscriptionRequests(): int
    {
        return CustomSubscriptionRequest::where('status', 'pending')
            ->where('created_at', '<', Carbon::now()->subMonth())
            ->count();
    }

    /**
     * Get users count created in current month.
     *
     * @return int
     */
    public function getCurrentMonthUsers(): int
    {
        return User::whereBetween('created_at', [
            Carbon::now()->startOfMonth(),
            Carbon::now()->endOfMonth()
        ])->count();
    }

    /**
     * Get exams count created in current month.
     *
     * @return int
     */
    public function getCurrentMonthExams(): int
    {
        return Exam::whereBetween('created_at', [
            Carbon::now()->startOfMonth(),
            Carbon::now()->endOfMonth()
        ])->count();
    }

    /**
     * Get questions count created in current month.
     *
     * @return int
     */
    public function getCurrentMonthQuestions(): int
    {
        return Question::whereBetween('created_at', [
            Carbon::now()->startOfMonth(),
            Carbon::now()->endOfMonth()
        ])->count();
    }

    /**
     * Get active subscriptions count created in current month.
     *
     * @return int
     */
    public function getCurrentMonthActiveSubscriptions(): int
    {
        return Subscription::where('status', 'active')
            ->whereBetween('created_at', [
                Carbon::now()->startOfMonth(),
                Carbon::now()->endOfMonth()
            ])->count();
    }

    /**
     * Get pending subscription requests count created in current month.
     *
     * @return int
     */
    public function getCurrentMonthPendingSubscriptionRequests(): int
    {
        return CustomSubscriptionRequest::where('status', 'pending')
            ->whereBetween('created_at', [
                Carbon::now()->startOfMonth(),
                Carbon::now()->endOfMonth()
            ])->count();
    }

    /**
     * Get user registrations grouped by month.
     *
     * @param int $months
     * @return Collection
     */
    public function getUserGrowthByMonth(int $months): Collection
    {
        return User::selectRaw('DATE_FORMAT(created_at, "%Y-%m") as month, count(*) as count')
            ->where('created_at', '>=', Carbon::now()->subMonths($months))
            ->groupBy('month')
            ->orderBy('month', 'asc')
            ->get();
    }

    /**
     * Get exam attempts grouped by date.
     *
     * @param int $days
     * @return Collection
     */
    public function getExamAttemptsByDate(int $days): Collection
    {
        return StudentExam::selectRaw('DATE(created_at) as date, count(*) as count')
            ->where('created_at', '>=', Carbon::now()->subDays($days))
            ->groupBy('date')
            ->orderBy('date', 'asc')
            ->get();
    }

    /**
     * Get passed exams count.
     *
     * @return int
     */
    public function getPassedExamsCount(): int
    {
        return StudentExam::where('status', StudentExamStatus::PASSED->value)->count();
    }

    /**
     * Get failed exams count.
     *
     * @return int
     */
    public function getFailedExamsCount(): int
    {
        return StudentExam::where('status', StudentExamStatus::FAILED->value)->count();
    }

    // ──────────────────────────────────────────────
    // New User Report
    // ──────────────────────────────────────────────

    /**
     * Get new user registrations grouped by date range.
     *
     * @param string $startDate
     * @param string $endDate
     * @param string $groupBy day|week|month
     * @return Collection
     */
    public function getNewUsersByDateRange(string $startDate, string $endDate, string $groupBy): Collection
    {
        $dateFormat = match ($groupBy) {
            'week' => '%Y-%u',
            'month' => '%Y-%m',
            default => '%Y-%m-%d',
        };

        $dateColumn = match ($groupBy) {
            'week' => 'DATE_FORMAT(created_at, "%Y-%u")',
            'month' => 'DATE_FORMAT(created_at, "%Y-%m")',
            default => 'DATE(created_at)',
        };

        return User::selectRaw("{$dateColumn} as date, count(*) as count")
            ->whereBetween('created_at', [$startDate . ' 00:00:00', $endDate . ' 23:59:59'])
            ->groupBy('date')
            ->orderBy('date', 'asc')
            ->get();
    }

    /**
     * Get new user registrations with role breakdown grouped by date range.
     *
     * @param string $startDate
     * @param string $endDate
     * @param string $groupBy day|week|month
     * @return Collection
     */
    public function getNewUserRoleBreakdown(string $startDate, string $endDate, string $groupBy): Collection
    {
        $dateFormat = match ($groupBy) {
            'week' => '%Y-%u',
            'month' => '%Y-%m',
            default => '%Y-%m-%d',
        };

        $dateColumn = match ($groupBy) {
            'week' => "DATE_FORMAT(users.created_at, '%Y-%u')",
            'month' => "DATE_FORMAT(users.created_at, '%Y-%m')",
            default => 'DATE(users.created_at)',
        };

        return User::selectRaw("{$dateColumn} as date, roles.name as role_name, count(*) as count")
            ->leftJoin('model_has_roles', function ($join) {
                $join->on('users.id', '=', 'model_has_roles.model_id')
                     ->where('model_has_roles.model_type', '=', User::class);
            })
            ->leftJoin('roles', 'model_has_roles.role_id', '=', 'roles.id')
            ->whereBetween('users.created_at', [$startDate . ' 00:00:00', $endDate . ' 23:59:59'])
            ->groupBy('date', 'role_name')
            ->orderBy('date', 'asc')
            ->get();
    }

    // ──────────────────────────────────────────────
    // Revenue Report
    // ──────────────────────────────────────────────

    /**
     * Get revenue (sum of payments) grouped by date range.
     *
     * @param string $startDate
     * @param string $endDate
     * @param string $groupBy day|week|month
     * @return Collection
     */
    public function getRevenueByDateRange(string $startDate, string $endDate, string $groupBy): Collection
    {
        $dateFormat = match ($groupBy) {
            'week' => '%Y-%u',
            'month' => '%Y-%m',
            default => '%Y-%m-%d',
        };

        $dateColumn = match ($groupBy) {
            'week' => "DATE_FORMAT(payments.payment_date, '%Y-%u')",
            'month' => "DATE_FORMAT(payments.payment_date, '%Y-%m')",
            default => 'DATE(payments.payment_date)',
        };

        return Payment::selectRaw("{$dateColumn} as date, SUM(payments.amount_w_tax) as revenue, COUNT(*) as payment_count")
            ->whereBetween('payments.payment_date', [$startDate, $endDate])
            ->groupBy('date')
            ->orderBy('date', 'asc')
            ->get();
    }

    /**
     * Get revenue grouped by date range and payment method (STRIPE/MOLLIE).
     *
     * @param string $startDate
     * @param string $endDate
     * @param string $groupBy day|week|month
     * @return Collection
     */
    public function getRevenueByPaymentMethod(string $startDate, string $endDate, string $groupBy): Collection
    {
        $dateColumn = match ($groupBy) {
            'week' => "DATE_FORMAT(payments.payment_date, '%Y-%u')",
            'month' => "DATE_FORMAT(payments.payment_date, '%Y-%m')",
            default => 'DATE(payments.payment_date)',
        };

        return Payment::selectRaw("{$dateColumn} as date, payments.method, SUM(payments.amount_w_tax) as revenue")
            ->whereBetween('payments.payment_date', [$startDate, $endDate])
            ->groupBy('date', 'payments.method')
            ->orderBy('date', 'asc')
            ->get();
    }

    /**
     * Get revenue grouped by date range and plan type (B2C/B2B).
     *
     * @param string $startDate
     * @param string $endDate
     * @param string $groupBy day|week|month
     * @return Collection
     */
    public function getRevenueByPlanType(string $startDate, string $endDate, string $groupBy): Collection
    {
        $dateColumn = match ($groupBy) {
            'week' => "DATE_FORMAT(payments.payment_date, '%Y-%u')",
            'month' => "DATE_FORMAT(payments.payment_date, '%Y-%m')",
            default => 'DATE(payments.payment_date)',
        };

        return Payment::selectRaw("{$dateColumn} as date, plans.type as plan_type, SUM(payments.amount_w_tax) as revenue")
            ->join('invoices', 'payments.invoice_id', '=', 'invoices.id')
            ->join('subscriptions', 'invoices.subscription_id', '=', 'subscriptions.id')
            ->join('plans', 'subscriptions.plan_id', '=', 'plans.id')
            ->whereBetween('payments.payment_date', [$startDate, $endDate])
            ->groupBy('date', 'plans.type')
            ->orderBy('date', 'asc')
            ->get();
    }

    /**
     * Get invoice summary (total invoiced, outstanding) for a date range.
     *
     * @param string $startDate
     * @param string $endDate
     * @return array
     */
    public function getInvoiceSummary(string $startDate, string $endDate): array
    {
        $totalInvoiced = Invoice::whereBetween('created_at', [$startDate . ' 00:00:00', $endDate . ' 23:59:59'])
            ->sum('amount_w_tax');

        $outstanding = Invoice::whereIn('status', ['UNPAID', 'OVERDUE'])
            ->whereBetween('created_at', [$startDate . ' 00:00:00', $endDate . ' 23:59:59'])
            ->sum('amount_w_tax');

        $outstandingCount = Invoice::whereIn('status', ['UNPAID', 'OVERDUE'])
            ->whereBetween('created_at', [$startDate . ' 00:00:00', $endDate . ' 23:59:59'])
            ->count();

        return [
            'total_invoiced' => (float) $totalInvoiced,
            'outstanding' => (float) $outstanding,
            'outstanding_count' => $outstandingCount,
        ];
    }

    /**
     * Get revenue grouped by date range with plan type totals for chart datasets.
     *
     * @param string $startDate
     * @param string $endDate
     * @param string $groupBy day|week|month
     * @return Collection
     */
    public function getRevenueByDateRangeForChart(string $startDate, string $endDate, string $groupBy): Collection
    {
        $dateColumn = match ($groupBy) {
            'week' => "DATE_FORMAT(payments.payment_date, '%Y-%u')",
            'month' => "DATE_FORMAT(payments.payment_date, '%Y-%m')",
            default => 'DATE(payments.payment_date)',
        };

        return Payment::selectRaw("{$dateColumn} as date,
                SUM(payments.amount_w_tax) as total_revenue,
                COALESCE(SUM(CASE WHEN plans.type = 'B2C' THEN payments.amount_w_tax ELSE 0 END), 0) as b2c_revenue,
                COALESCE(SUM(CASE WHEN plans.type = 'B2B' THEN payments.amount_w_tax ELSE 0 END), 0) as b2b_revenue")
            ->join('invoices', 'payments.invoice_id', '=', 'invoices.id')
            ->join('subscriptions', 'invoices.subscription_id', '=', 'subscriptions.id')
            ->join('plans', 'subscriptions.plan_id', '=', 'plans.id')
            ->whereBetween('payments.payment_date', [$startDate, $endDate])
            ->groupBy('date')
            ->orderBy('date', 'asc')
            ->get();
    }
}
