<?php

namespace App\Services;

use App\Repositories\Contracts\IPartnerDashboardRepository;
use App\Repositories\Contracts\ISubscriptionRepository;
use App\Services\Contracts\IPartnerDashboardService;

class PartnerDashboardService implements IPartnerDashboardService
{
    protected IPartnerDashboardRepository $partnerDashboardRepository;
    protected ISubscriptionRepository $subscriptionRepository;

    public function __construct(
        IPartnerDashboardRepository $partnerDashboardRepository,
        ISubscriptionRepository $subscriptionRepository
    ) {
        $this->partnerDashboardRepository = $partnerDashboardRepository;
        $this->subscriptionRepository = $subscriptionRepository;
    }

    /**
     * Get dashboard statistics for a partner.
     *
     * @param string $partnerId
     * @return array
     */
    public function getDashboardStatistics(string $partnerId): array
    {
        // Get student counts
        $activeStudentsCount = $this->partnerDashboardRepository->getActiveStudentsCount($partnerId);
        $allStudentsCount = $this->partnerDashboardRepository->getAllStudentsCount($partnerId);
        $studentIds = $this->partnerDashboardRepository->getActiveStudentIds($partnerId);

        // Get subscription info
        $subscription = $this->subscriptionRepository->findActiveByUserId($partnerId);
        $totalSlots = $subscription?->total_slot ?? 0;
        $availableSlots = max(0, $totalSlots - $activeStudentsCount);
        $slotsUsagePercentage = $totalSlots > 0 ? round(($activeStudentsCount / $totalSlots) * 100) : 0;

        // Current month statistics
        $currentMonthStart = now()->startOfMonth();
        $currentMonthEnd = now()->endOfMonth();
        
        $currentMonthStats = $this->partnerDashboardRepository->getExamStatistics(
            $studentIds,
            $currentMonthStart,
            $currentMonthEnd
        );
        
        $currentMonthPassRate = $currentMonthStats['total'] > 0 
            ? round(($currentMonthStats['passed'] / $currentMonthStats['total']) * 100) 
            : 0;

        $newStudentsInvited = $this->partnerDashboardRepository->getNewStudentsInvitedCount(
            $partnerId,
            $currentMonthStart,
            $currentMonthEnd
        );

        // Study activity
        $activeStudentsToday = $this->partnerDashboardRepository->getActiveStudentsTodayCount($studentIds);
        $longestStreak = $this->partnerDashboardRepository->calculateLongestStreak($studentIds);
        $totalQuestionsAnswered = $this->partnerDashboardRepository->getTotalQuestionsAnswered($studentIds);

        // All-time statistics
        $allTimeStats = $this->partnerDashboardRepository->getExamStatistics($studentIds);
        $overallPassRate = $allTimeStats['total'] > 0 
            ? round(($allTimeStats['passed'] / $allTimeStats['total']) * 100) 
            : 0;

        return [
            'subscription' => [
                'plan_name' => $subscription?->plan?->name ?? 'No Active Plan',
                'total_slots' => $totalSlots,
                'active_students' => $activeStudentsCount,
                'available_slots' => $availableSlots,
                'slots_usage_percentage' => $slotsUsagePercentage,
            ],
            'current_month' => [
                'exams_taken' => $currentMonthStats['total'],
                'exams_passed' => $currentMonthStats['passed'],
                'pass_rate' => $currentMonthPassRate,
                'new_students_invited' => $newStudentsInvited,
            ],
            'study_activity' => [
                'longest_study_streak_days' => $longestStreak,
                'active_students_today' => $activeStudentsToday,
                'total_practice_questions_answered' => $totalQuestionsAnswered,
            ],
            'all_time' => [
                'total_students_invited' => $allStudentsCount,
                'total_exams' => $allTimeStats['total'],
                'total_passed' => $allTimeStats['passed'],
                'overall_pass_rate' => $overallPassRate,
            ],
        ];
    }

    /**
     * Get partner history statistics.
     *
     * @param string $partnerId
     * @param string|null $period
     * @param int|null $year
     * @return array
     */
    public function getPartnerHistory(string $partnerId, ?string $period = 'all_time', ?int $year = null): array
    {
        // Get active student IDs
        $studentIds = $this->partnerDashboardRepository->getActiveStudentIds($partnerId);

        // Determine date range based on period
        $startDate = null;
        $endDate = now();

        switch ($period) {
            case 'month':
                $startDate = now()->startOfMonth();
                break;
            case 'year':
                if ($year) {
                    $startDate = \Carbon\Carbon::create($year, 1, 1)->startOfYear();
                    $endDate = \Carbon\Carbon::create($year, 12, 31)->endOfYear();
                } else {
                    $startDate = now()->startOfYear();
                }
                break;
            case 'all_time':
            default:
                // Get the earliest student exam date
                $earliestExam = \App\Models\StudentExam::whereIn('user_id', $studentIds)
                    ->orderBy('created_at', 'asc')
                    ->first();
                $startDate = $earliestExam ? $earliestExam->created_at : now()->subYears(5);
                break;
        }

        // Get exam statistics for the period
        $examStats = $this->partnerDashboardRepository->getExamStatistics($studentIds, $startDate, $endDate);

        // Get total students invited (all time for context)
        $totalStudentsInvited = $this->partnerDashboardRepository->getAllStudentsCount($partnerId);

        return [
            'total_students_invited' => $totalStudentsInvited,
            'total_exams' => $examStats['total'],
            'total_passed' => $examStats['passed'],
        ];
    }
}
