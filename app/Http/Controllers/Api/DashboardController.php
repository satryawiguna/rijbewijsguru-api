<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\UpdateProgressNotificationRequest;
use App\Services\Contracts\IStudentExamService;
use App\Services\Contracts\ICategoryService;
use App\Services\Contracts\IPartnerDashboardService;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\DB;

class DashboardController extends Controller
{
    protected IStudentExamService $studentExamService;
    protected ICategoryService $categoryService;
    protected IPartnerDashboardService $partnerDashboardService;

    public function __construct(
        IStudentExamService $studentExamService,
        ICategoryService $categoryService,
        IPartnerDashboardService $partnerDashboardService
    ) {
        $this->studentExamService = $studentExamService;
        $this->categoryService = $categoryService;
        $this->partnerDashboardService = $partnerDashboardService;
    }

    /**
     * Dashboard Statistics at Student.
     *
     * @group Dashboard
     *
     * @return JsonResponse
     */
    public function statistics(Request $request): JsonResponse
    {
        $user = $request->user();

        $stats = $this->studentExamService->getDashboardStatistics($user->id);

        return response()->json([
            'type' => 'SUCCESS',
            'code_status' => 200,
            'result' => [
                'total_exams' => $stats['total_exams'],
                'passed_exams' => $stats['passed_exams'],
                'average_score' => $stats['average_score'],
                'study_streak_days' => $stats['study_streak_days'],
            ],
        ]);
    }

    /**
     * Dashboard Achievements at Student.
     *
     * @group Dashboard
     *
     * Get a list of achievements with their unlocked status, icons, and colors.
     * Returns all available achievements with indicators of which ones have been unlocked
     * based on the student's performance and activity.
     *
     * @return JsonResponse
     */
    public function achievements(Request $request): JsonResponse
    {
        $user = $request->user();

        $achievements = $this->studentExamService->getAchievements($user->id);

         return response()->json([
            'type' => 'SUCCESS',
            'code_status' => 200,
            'result' => $achievements,
        ]);
    }
    /**
     * Dashboard Chance of Success at Student.
     *
     * Calculate the chance of success for a student based on their exam performance.
     * The calculation considers multiple factors:
     * - Average Score (40% weight): Based on highest scores from each unique exam
     * - Pass Rate (25% weight): Ratio of passed exams to total completed exams
     * - Recent Performance (20% weight): Performance trend in the last 5 exam attempts
     * - Practice Consistency (15% weight): Based on study streak and exam frequency
     *
     * @group Dashboard
     *
     * @response {
     *   "type": "SUCCESS",
     *   "code_status": 200,
     *   "result": {
     *     "success_probability": 75.50,
     *     "components": {
     *       "average_score": 82.30,
     *       "pass_rate": 85.00,
     *       "recent_performance": 78.50,
     *       "practice_consistency": 60.00
     *     },
     *     "insights": {
     *       "total_exams_taken": 20,
     *       "passed_exams": 17,
     *       "failed_exams": 3,
     *       "study_streak_days": 12
     *     },
     *     "recommendation": "Great progress! Keep up your consistent study habits."
     *   }
     * }
     *
     * @return JsonResponse
     */
    public function chanceOfSuccess(Request $request): JsonResponse
    {
        $user = $request->user();

        $probability = $this->studentExamService->calculateSuccessProbability($user->id);

        // Generate recommendation based on probability
        $recommendation = $this->generateRecommendation($probability['success_probability'], $probability);

        return response()->json([
            'type' => 'SUCCESS',
            'code_status' => 200,
            'result' => [
                'success_probability' => round($probability['success_probability']),
                'components' => [
                    'average_score' => $probability['average_score'],
                    'pass_rate' => $probability['pass_rate'],
                    'recent_performance' => $probability['recent_performance'],
                    'practice_consistency' => $probability['practice_consistency'],
                ],
                'insights' => [
                    'total_exams_taken' => $probability['total_exams_taken'],
                    'passed_exams' => $probability['passed_exams'],
                    'failed_exams' => $probability['failed_exams'],
                    'study_streak_days' => $probability['study_streak_days'],
                ],
                'recommendation' => $recommendation,
            ],
        ]);
    }
    /**
     * Dashboard Focus on your weakness at Student.
     * @return JsonResponse
     */
    public function focusOnWeakness(Request $request): JsonResponse
    {
        $user = $request->user();

        $weakestCategories = $this->categoryService->getWeakestCategories($user->id);

        return response()->json([
            'type' => 'SUCCESS',
            'code_status' => 200,
            'result' => $weakestCategories,
        ]);
    }
            
    /**
     * Generate personalized recommendation based on success probability.
     *
     * @param float $probability
     * @param array $data
     * @return string
     */
    private function generateRecommendation(float $probability, array $data): string
    {
        if ($probability >= 80) {
            return "Excellent! You're performing exceptionally well. You have a very high chance of success. Keep maintaining your excellent study habits!";
        } elseif ($probability >= 65) {
            return "Great progress! You're on the right track. Continue practicing regularly to improve your chances even further.";
        } elseif ($probability >= 50) {
            return "You're making good progress. Consider increasing your practice frequency and reviewing areas where you've struggled to boost your success rate.";
        } elseif ($probability >= 35) {
            return "Keep working hard! Focus on consistent daily practice and review your previous exam mistakes to improve your performance.";
        } elseif ($probability > 0) {
            return "Don't give up! Start with regular daily practice, focus on understanding fundamental concepts, and gradually build your confidence.";
        } else {
            return "Begin your learning journey! Complete some practice exams to get personalized insights on your progress.";
        }
    }

    /**
     * Dashboard Statistics at Partner.
     *
     * @group Dashboard
     *
     * Retrieves aggregated statistics for the partner dashboard overview including
     * subscription info, current month stats, study activity, and all-time metrics.
     *
     * @authenticated
     *
     * @response 200 {
     *   "type": "SUCCESS",
     *   "code_status": 200,
     *   "result": {
     *     "subscription": {
     *       "plan_name": "Pro Plan",
     *       "total_slots": 25,
     *       "active_students": 4,
     *       "available_slots": 21,
     *       "slots_usage_percentage": 16
     *     },
     *     "current_month": {
     *       "exams_taken": 72,
     *       "exams_passed": 14,
     *       "pass_rate": 19,
     *       "new_students_invited": 2
     *     },
     *     "study_activity": {
     *       "longest_study_streak_days": 7,
     *       "active_students_today": 3,
     *       "total_practice_questions_answered": 1250
     *     },
     *     "all_time": {
     *       "total_students_invited": 22,
     *       "total_exams": 281,
     *       "total_passed": 177,
     *       "overall_pass_rate": 63
     *     }
     *   }
     * }
     *
     * @return JsonResponse
     */
    public function partnerStatistics(Request $request): JsonResponse
    {
        try {
            $partner = $request->user();
            
            $stats = $this->partnerDashboardService->getDashboardStatistics($partner->id);

            return response()->json([
                'type' => 'SUCCESS',
                'code_status' => 200,
                'result' => $stats,
            ], 200);
        } catch (\Exception $e) {
            return response()->json([
                'type' => 'ERROR',
                'code_status' => 500,
                'message' => 'Failed to retrieve dashboard statistics: ' . $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Dashboard History at Partner.
     *
     * @group Dashboard
     *
     * Retrieves historical statistics and achievements for the partner including
     * total students invited, exam statistics, most improved students, and monthly breakdown.
     *
     * @authenticated
     *
     * @queryParam period string optional Time period filter (all_time, year, month). Example: all_time
     * @queryParam year integer optional Specific year (e.g., 2024). Example: 2024
     *
     * @response 200 {
     *   "type": "SUCCESS",
     *   "code_status": 200,
     *   "result": {
     *     "total_students_invited": 22,
     *     "total_exams": 281,
     *     "total_passed": 177
     *   }
     * }
     *
     * @return JsonResponse
     */
    public function partnerHistory(Request $request): JsonResponse
    {
        try {
            // Validate request parameters
            $request->validate([
                'period' => 'nullable|string|in:all_time,year,month',
                'year' => 'nullable|integer|min:2000|max:' . (date('Y') + 1),
            ]);

            $partner = $request->user();
            $period = $request->input('period', 'all_time');
            $year = $request->input('year');
            
            $history = $this->partnerDashboardService->getPartnerHistory($partner->id, $period, $year);

            return response()->json([
                'type' => 'SUCCESS',
                'code_status' => 200,
                'result' => $history,
            ], 200);
        } catch (\Illuminate\Validation\ValidationException $e) {
            return response()->json([
                'type' => 'ERROR',
                'code_status' => 400,
                'message' => 'Validation failed',
                'errors' => $e->errors(),
            ], 400);
        } catch (\Exception $e) {
            return response()->json([
                'type' => 'ERROR',
                'code_status' => 500,
                'message' => 'Failed to retrieve partner history: ' . $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Update Progress Notification Settings at Partner.
     *
     * @group Dashboard
     *
     * Update the partner's student progress notification preferences.
     * Partners can choose to receive weekly, monthly, or no progress reports via email.
     *
     * @authenticated
     *
     * @bodyParam student_progress_update_period string required The notification frequency. Options: NEVER, WEEKLY, MONTHLY. Example: WEEKLY
     *
     * @response 200 {
     *   "type": "SUCCESS",
     *   "code_status": 200,
     *   "result": {
     *     "student_progress_update_period": "WEEKLY",
     *     "updated_at": "2025-12-17T10:30:00Z"
     *   },
     *   "message": "Progress notification settings updated successfully"
     * }
     *
     * @response 400 {
     *   "type": "ERROR",
     *   "code_status": 400,
     *   "message": "Validation failed",
     *   "errors": {
     *     "student_progress_update_period": ["Progress update period must be one of: NEVER, WEEKLY, MONTHLY."]
     *   }
     * }
     *
     * @response 404 {
     *   "type": "ERROR",
     *   "code_status": 404,
     *   "message": "Partner profile not found"
     * }
     *
     * @param UpdateProgressNotificationRequest $request
     * @return JsonResponse
     */
    public function updateProgressNotificationSettings(UpdateProgressNotificationRequest $request): JsonResponse
    {
        try {
            DB::beginTransaction();

            $partner = $request->user();

            // Check if profile exists
            if (!$partner->profile) {
                DB::rollBack();
                return response()->json([
                    'type' => 'ERROR',
                    'code_status' => 404,
                    'message' => 'Partner profile not found. Please create a profile first.',
                ], 404);
            }

            // Update the preference
            $partner->profile->update([
                'student_progress_update_period' => $request->input('student_progress_update_period'),
            ]);

            DB::commit();

            return response()->json([
                'type' => 'SUCCESS',
                'code_status' => 200,
                'result' => [
                    'student_progress_update_period' => $partner->profile->student_progress_update_period->value,
                    'updated_at' => $partner->profile->updated_at,
                ],
                'message' => 'Progress notification settings updated successfully',
            ], 200);

        } catch (\Illuminate\Auth\Access\AuthorizationException $e) {
            DB::rollBack();
            return response()->json([
                'type' => 'ERROR',
                'code_status' => 403,
                'message' => $e->getMessage(),
            ], 403);

        } catch (\Illuminate\Validation\ValidationException $e) {
            DB::rollBack();
            return response()->json([
                'type' => 'ERROR',
                'code_status' => 400,
                'message' => 'Validation failed',
                'errors' => $e->errors(),
            ], 400);

        } catch (\Exception $e) {
            DB::rollBack();
            return response()->json([
                'type' => 'ERROR',
                'code_status' => 500,
                'message' => 'Failed to update progress notification settings: ' . $e->getMessage(),
            ], 500);
        }
    }
}

