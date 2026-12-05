<?php

namespace App\Repositories;

use App\Enums\PartnerStudentStatus;
use App\Enums\StudentExamStatus;
use App\Models\PartnerStudent;
use App\Models\StudentExam;
use App\Repositories\Contracts\IPartnerDashboardRepository;
use Illuminate\Support\Facades\DB;

class PartnerDashboardRepository implements IPartnerDashboardRepository
{
    /**
     * Get active students count for a partner.
     *
     * @param string $partnerId
     * @return int
     */
    public function getActiveStudentsCount(string $partnerId): int
    {
        return PartnerStudent::where('partner_id', $partnerId)
            ->where('status', PartnerStudentStatus::ACTIVE->value)
            ->count();
    }

    /**
     * Get all students count for a partner (PENDING + ACTIVE).
     *
     * @param string $partnerId
     * @return int
     */
    public function getAllStudentsCount(string $partnerId): int
    {
        return PartnerStudent::where('partner_id', $partnerId)
            ->whereIn('status', [PartnerStudentStatus::PENDING->value, PartnerStudentStatus::ACTIVE->value])
            ->count();
    }

    /**
     * Get active student IDs for a partner.
     *
     * @param string $partnerId
     * @return array
     */
    public function getActiveStudentIds(string $partnerId): array
    {
        return PartnerStudent::where('partner_id', $partnerId)
            ->where('status', PartnerStudentStatus::ACTIVE->value)
            ->pluck('student_id')
            ->toArray();
    }

    /**
     * Get new students invited count in a date range.
     *
     * @param string $partnerId
     * @param \Carbon\Carbon $startDate
     * @param \Carbon\Carbon $endDate
     * @return int
     */
    public function getNewStudentsInvitedCount(string $partnerId, $startDate, $endDate): int
    {
        return PartnerStudent::where('partner_id', $partnerId)
            ->whereBetween('created_at', [$startDate, $endDate])
            ->count();
    }

    /**
     * Get exam statistics for student IDs in a date range.
     *
     * @param array $studentIds
     * @param \Carbon\Carbon|null $startDate
     * @param \Carbon\Carbon|null $endDate
     * @return array ['total' => int, 'passed' => int]
     */
    public function getExamStatistics(array $studentIds, $startDate = null, $endDate = null): array
    {
        if (empty($studentIds)) {
            return ['total' => 0, 'passed' => 0];
        }

        $query = StudentExam::whereIn('user_id', $studentIds);

        if ($startDate && $endDate) {
            $query->whereBetween('created_at', [$startDate, $endDate]);
        }

        $exams = $query->get();

        return [
            'total' => $exams->count(),
            'passed' => $exams->where('status', StudentExamStatus::PASSED)->count(),
        ];
    }

    /**
     * Get active students today count.
     *
     * @param array $studentIds
     * @return int
     */
    public function getActiveStudentsTodayCount(array $studentIds): int
    {
        if (empty($studentIds)) {
            return 0;
        }

        $todayStart = now()->startOfDay();
        $todayEnd = now()->endOfDay();

        return StudentExam::whereIn('user_id', $studentIds)
            ->whereBetween('created_at', [$todayStart, $todayEnd])
            ->distinct('user_id')
            ->count('user_id');
    }

    /**
     * Get total practice questions answered.
     *
     * @param array $studentIds
     * @return int
     */
    public function getTotalQuestionsAnswered(array $studentIds): int
    {
        if (empty($studentIds)) {
            return 0;
        }

        return (int) StudentExam::whereIn('user_id', $studentIds)
            ->sum(DB::raw('correct_answer_count + incorrect_answer_count'));
    }

    /**
     * Calculate longest study streak in days.
     *
     * @param array $studentIds
     * @return int
     */
    public function calculateLongestStreak(array $studentIds): int
    {
        if (empty($studentIds)) {
            return 0;
        }

        // Get all exam dates for partner's students, grouped by date
        $examDates = StudentExam::whereIn('user_id', $studentIds)
            ->select(DB::raw('DATE(created_at) as exam_date'))
            ->distinct()
            ->orderBy('exam_date', 'desc')
            ->pluck('exam_date')
            ->map(fn($date) => \Carbon\Carbon::parse($date))
            ->toArray();

        if (empty($examDates)) {
            return 0;
        }

        $longestStreak = 1;
        $currentStreak = 1;

        for ($i = 0; $i < count($examDates) - 1; $i++) {
            $diffInDays = $examDates[$i]->diffInDays($examDates[$i + 1]);
            
            if ($diffInDays === 1) {
                $currentStreak++;
                $longestStreak = max($longestStreak, $currentStreak);
            } else {
                $currentStreak = 1;
            }
        }

        return $longestStreak;
    }

    /**
     * Get monthly exam breakdown for a time period.
     *
     * @param array $studentIds
     * @param \Carbon\Carbon $startDate
     * @param \Carbon\Carbon $endDate
     * @return array
     */
    public function getMonthlyBreakdown(array $studentIds, $startDate, $endDate): array
    {
        if (empty($studentIds)) {
            return [];
        }

        $monthlyStats = StudentExam::whereIn('user_id', $studentIds)
            ->whereBetween('created_at', [$startDate, $endDate])
            ->selectRaw('YEAR(created_at) as year, MONTH(created_at) as month, COUNT(*) as total')
            ->groupBy(DB::raw('YEAR(created_at), MONTH(created_at)'))
            ->orderBy(DB::raw('YEAR(created_at)'))
            ->orderBy(DB::raw('MONTH(created_at)'))
            ->get();

        $breakdown = [];
        foreach ($monthlyStats as $stat) {
            $monthKey = sprintf('%04d-%02d', $stat->year, $stat->month);
            
            // Get passed count for this month
            $passed = StudentExam::whereIn('user_id', $studentIds)
                ->whereYear('created_at', $stat->year)
                ->whereMonth('created_at', $stat->month)
                ->where('status', StudentExamStatus::PASSED->value)
                ->count();
            
            $passRate = $stat->total > 0 ? round(($passed / $stat->total) * 100) : 0;
            
            $breakdown[] = [
                'month' => $monthKey,
                'exams' => $stat->total,
                'passed' => $passed,
                'pass_rate' => $passRate,
            ];
        }

        return $breakdown;
    }

    /**
     * Get most improved students based on score progression.
     *
     * @param string $partnerId
     * @param int $limit
     * @return array
     */
    public function getMostImprovedStudents(string $partnerId, int $limit = 3): array
    {
        $students = PartnerStudent::where('partner_id', $partnerId)
            ->where('status', PartnerStudentStatus::ACTIVE->value)
            ->with('student.profile')
            ->get();

        $improvements = [];

        foreach ($students as $partnerStudent) {
            $studentId = $partnerStudent->student_id;
            
            // Get all completed exams ordered by date
            $exams = StudentExam::where('user_id', $studentId)
                ->whereIn('status', [StudentExamStatus::PASSED->value, StudentExamStatus::FAILED->value])
                ->whereNotNull('score')
                ->orderBy('taken_end_date', 'asc')
                ->get();

            if ($exams->count() < 2) {
                continue; // Need at least 2 exams to calculate improvement
            }

            // Calculate improvement: compare first 3 vs last 3 exam averages
            $firstBatch = $exams->take(min(3, (int)floor($exams->count() / 2)));
            $lastBatch = $exams->reverse()->take(min(3, (int)ceil($exams->count() / 2)));

            $firstAverage = $firstBatch->avg('score');
            $lastAverage = $lastBatch->avg('score');

            if ($firstAverage > 0) {
                $improvementPercentage = round((($lastAverage - $firstAverage) / $firstAverage) * 100);
                
                if ($improvementPercentage > 0) {
                    $studentName = ($partnerStudent->student->profile->first_name ?? '') . ' ' . 
                                 ($partnerStudent->student->profile->last_name ?? '');
                    
                    $improvements[] = [
                        'name' => trim($studentName) ?: $partnerStudent->student->email,
                        'improvement_percentage' => $improvementPercentage,
                    ];
                }
            }
        }

        // Sort by improvement percentage descending and take top N
        usort($improvements, fn($a, $b) => $b['improvement_percentage'] <=> $a['improvement_percentage']);

        return array_slice($improvements, 0, $limit);
    }

    /**
     * Get average success probability for all active students.
     *
     * @param array $studentIds
     * @return float
     */
    public function getAverageSuccessProbability(array $studentIds): float
    {
        if (empty($studentIds)) {
            return 0.0;
        }

        // Calculate simple average based on pass rate and average score
        $totalProbability = 0;
        $studentsWithData = 0;

        foreach ($studentIds as $studentId) {
            $exams = StudentExam::where('user_id', $studentId)
                ->whereIn('status', [StudentExamStatus::PASSED->value, StudentExamStatus::FAILED->value])
                ->whereNotNull('score')
                ->get();

            if ($exams->isEmpty()) {
                continue;
            }

            $totalExams = $exams->count();
            $passedExams = $exams->where('status', StudentExamStatus::PASSED->value)->count();
            $averageScore = $exams->avg('score');
            
            // Simple probability based on pass rate and average score
            $passRate = $totalExams > 0 ? ($passedExams / $totalExams) : 0;
            $probability = ($passRate * 0.5 + ($averageScore / 100) * 0.5) * 100;
            
            $totalProbability += $probability;
            $studentsWithData++;
        }

        return $studentsWithData > 0 ? round($totalProbability / $studentsWithData) : 0.0;
    }
}
