<?php

namespace App\Http\Controllers\Api\Admin;

use App\Http\Controllers\Controller;
use App\Services\Contracts\IAdminDashboardService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
class DashboardController extends Controller
{
    protected IAdminDashboardService $adminDashboardService;

    public function __construct(IAdminDashboardService $adminDashboardService)
    {
        $this->adminDashboardService = $adminDashboardService;
    }

    /**
     * Summary at Admin
     * 
     * @group Admin Dashboard
     * 
     * @return JsonResponse
     */
    public function summary(): JsonResponse
    {
        $summary = $this->adminDashboardService->getSummaryStatistics();

        return response()->json([
            'type' => 'SUCCESS',
            'code_status' => 200,
            'result' => $summary
        ]);
    }

    /**
     * User Growth at Admin
     * 
     * @group Admin Dashboard
     * 
     * @return JsonResponse
     */
    public function userGrowth(): JsonResponse
    {
        $userGrowthData = $this->adminDashboardService->getUserGrowthData();

        return response()->json([
            'type' => 'SUCCESS',
            'code_status' => 200,
            'result' => $userGrowthData
        ]);
    }

    /**
     * Exam Attempts at Admin
     * 
     * @group Admin Dashboard
     * 
     * @return JsonResponse
     */
    public function examAttempts(): JsonResponse
    {
        $examAttemptsData = $this->adminDashboardService->getExamAttemptsData();

        return response()->json([
            'type' => 'SUCCESS',
            'code_status' => 200,
            'result' => $examAttemptsData
        ]);
    }

    /**
     * Pass/Fail Ratio at Admin
     * 
     * @group Admin Dashboard
     * 
     * @return JsonResponse
     */
    public function passFailRatio(): JsonResponse
    {
        $passFailRatio = $this->adminDashboardService->getPassFailRatio();

        return response()->json([
            'type' => 'SUCCESS',
            'code_status' => 200,
            'result' => $passFailRatio
        ]);
    }

    // ──────────────────────────────────────────────
    // New User Report
    // ──────────────────────────────────────────────

    /**
     * New User Report
     *
     * @group Admin Dashboard
     *
     * Get new user registrations within a date range with optional grouping.
     * Returns chart-ready data with role breakdown for frontend visualization.
     *
     * @authenticated
     *
     * @queryParam start_date string required Start date (Y-m-d). Example: 2026-01-01
     * @queryParam end_date string required End date (Y-m-d). Example: 2026-06-10
     * @queryParam group_by string optional Group by period: day, week, month. Default: day. Example: month
     *
     * @response {
     *   "type": "SUCCESS",
     *   "code_status": 200,
     *   "result": {
     *     "summary": { "total_new_users": 42, "avg_daily": 3.5, "peak_day": "2026-06-01", "peak_count": 12 },
     *     "period": { "start_date": "2026-01-01", "end_date": "2026-06-10" },
     *     "chart_data": { "labels": [...], "datasets": [...] },
     *     "breakdown": [...]
     *   }
     * }
     *
     * @param Request $request
     * @return JsonResponse
     */
    public function newUsers(Request $request): JsonResponse
    {
        $request->validate([
            'start_date' => 'required|date',
            'end_date'   => 'required|date|after_or_equal:start_date',
            'group_by'   => 'nullable|in:day,week,month',
        ]);

        $report = $this->adminDashboardService->getNewUserReport(
            $request->input('start_date'),
            $request->input('end_date'),
            $request->input('group_by', 'day')
        );

        return response()->json([
            'type' => 'SUCCESS',
            'code_status' => 200,
            'result' => $report,
        ]);
    }

    /**
     * New User Report PDF Export
     *
     * @group Admin Dashboard
     *
     * Export new user registrations report as a downloadable PDF.
     *
     * @authenticated
     *
     * @queryParam start_date string required Start date (Y-m-d). Example: 2026-01-01
     * @queryParam end_date string required End date (Y-m-d). Example: 2026-06-10
     * @queryParam group_by string optional Group by period: day, week, month. Default: day. Example: month
     *
     * @param Request $request
     * @return \Illuminate\Http\JsonResponse
     */
    public function exportNewUsersPdf(Request $request): \Illuminate\Http\JsonResponse
    {
        $request->validate([
            'start_date' => 'required|date',
            'end_date'   => 'required|date|after_or_equal:start_date',
            'group_by'   => 'nullable|in:day,week,month',
        ]);

        $safeFilename = $this->adminDashboardService->exportNewUserReportPdf(
            $request->input('start_date'),
            $request->input('end_date'),
            $request->input('group_by', 'day')
        );

        return response()->json([
            'type'        => 'SUCCESS',
            'code_status' => 200,
            'result'      => [
                'download_url' => url('/api/temp-download/' . $safeFilename),
            ],
        ]);
    }

    // ──────────────────────────────────────────────
    // Revenue Report
    // ──────────────────────────────────────────────

    /**
     * Revenue Report
     *
     * @group Admin Dashboard
     *
     * Get revenue data within a date range with optional grouping.
     * Returns chart-ready data with payment method and plan type breakdowns.
     *
     * @authenticated
     *
     * @queryParam start_date string required Start date (Y-m-d). Example: 2026-01-01
     * @queryParam end_date string required End date (Y-m-d). Example: 2026-06-10
     * @queryParam group_by string optional Group by period: day, week, month. Default: month. Example: month
     *
     * @response {
     *   "type": "SUCCESS",
     *   "code_status": 200,
     *   "result": {
     *     "summary": { "total_revenue": 12500, "total_payments": 85, "average_payment": 147.06, "total_invoiced": 15000, "outstanding": 2500 },
     *     "period": { "start_date": "2026-01-01", "end_date": "2026-06-10" },
     *     "chart_data": { "labels": [...], "datasets": [...] },
     *     "payment_method_chart": { "labels": ["Stripe", "Mollie"], "datasets": [...] },
     *     "breakdown": [...]
     *   }
     * }
     *
     * @param Request $request
     * @return JsonResponse
     */
    public function revenue(Request $request): JsonResponse
    {
        $request->validate([
            'start_date' => 'required|date',
            'end_date'   => 'required|date|after_or_equal:start_date',
            'group_by'   => 'nullable|in:day,week,month',
        ]);

        $report = $this->adminDashboardService->getRevenueReport(
            $request->input('start_date'),
            $request->input('end_date'),
            $request->input('group_by', 'month')
        );

        return response()->json([
            'type' => 'SUCCESS',
            'code_status' => 200,
            'result' => $report,
        ]);
    }

    /**
     * Revenue Report PDF Export
     *
     * @group Admin Dashboard
     *
     * Export revenue report as a downloadable PDF.
     *
     * @authenticated
     *
     * @queryParam start_date string required Start date (Y-m-d). Example: 2026-01-01
     * @queryParam end_date string required End date (Y-m-d). Example: 2026-06-10
     * @queryParam group_by string optional Group by period: day, week, month. Default: month. Example: month
     *
     * @param Request $request
     * @return \Illuminate\Http\JsonResponse
     */
    public function exportRevenuePdf(Request $request): \Illuminate\Http\JsonResponse
    {
        $request->validate([
            'start_date' => 'required|date',
            'end_date'   => 'required|date|after_or_equal:start_date',
            'group_by'   => 'nullable|in:day,week,month',
        ]);

        $safeFilename = $this->adminDashboardService->exportRevenueReportPdf(
            $request->input('start_date'),
            $request->input('end_date'),
            $request->input('group_by', 'month')
        );

        return response()->json([
            'type'        => 'SUCCESS',
            'code_status' => 200,
            'result'      => [
                'download_url' => url('/api/temp-download/' . $safeFilename),
            ],
        ]);
    }
}

