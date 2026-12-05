<?php

namespace App\Services;

use App\Enums\StudentExamStatus;
use App\Mail\BadgeEarnedMail;
use App\Models\Exam;
use App\Models\StudentBadge;
use App\Models\StudentExam;
use App\Models\User;
use App\Repositories\Contracts\IBadgeRepository;
use App\Services\Contracts\IBadgeService;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;

class BadgeService implements IBadgeService
{
    protected IBadgeRepository $badgeRepository;

    public function __construct(IBadgeRepository $badgeRepository)
    {
        $this->badgeRepository = $badgeRepository;
    }

    /**
     * Check and award badges based on student's completed exam count or exam sequence.
     *
     * @param string $userId
     * @param int|null $completedExamId The exam ID that was just completed (for sequence-based badges)
     * @return array Array of newly earned badges
     */
    public function checkAndAwardBadges(string $userId, ?int $completedExamId = null): array
    {
        // --- Exam Count based badges ---
        // Count completed exams (excludes exercises due to StudentExam global scope)
        $totalCompleted = StudentExam::where('user_id', $userId)
            ->whereIn('status', [StudentExamStatus::PASSED, StudentExamStatus::FAILED])
            ->count();

        $passedCount = StudentExam::where('user_id', $userId)
            ->where('status', StudentExamStatus::PASSED)
            ->count();

        // Find exam-count badges that the student qualifies for
        $eligibleBadges = $this->badgeRepository->findActiveByThreshold($totalCompleted, false);
        $eligiblePassBadges = $this->badgeRepository->findActiveByThreshold($passedCount, true);

        // --- Sequence based badges ---
        $sequenceEligibleBadges = collect();
        $sequenceEligiblePassBadges = collect();

        if ($completedExamId) {
            $exam = Exam::find($completedExamId);
            if ($exam && $exam->sequence !== null) {
                // Check if the student PASSED this exam
                $passedThisExam = StudentExam::where('user_id', $userId)
                    ->where('exam_id', $completedExamId)
                    ->where('status', StudentExamStatus::PASSED)
                    ->exists();

                // Check if the student COMPLETED (PASSED or FAILED) this exam
                $completedThisExam = StudentExam::where('user_id', $userId)
                    ->where('exam_id', $completedExamId)
                    ->whereIn('status', [StudentExamStatus::PASSED, StudentExamStatus::FAILED])
                    ->exists();

                if ($completedThisExam) {
                    $sequenceEligibleBadges = $this->badgeRepository->findActiveByExamSequence($exam->sequence, false);
                }

                if ($passedThisExam) {
                    $sequenceEligiblePassBadges = $this->badgeRepository->findActiveByExamSequence($exam->sequence, true);
                }
            }
        }

        // Merge all eligible badges
        $allEligible = $eligibleBadges
            ->merge($eligiblePassBadges)
            ->merge($sequenceEligibleBadges)
            ->merge($sequenceEligiblePassBadges);

        $newlyEarned = [];

        foreach ($allEligible as $badge) {
            // Check if already earned
            $existing = StudentBadge::where('user_id', $userId)
                ->where('badge_id', $badge->id)
                ->exists();

            if ($existing) {
                continue;
            }

            try {
                DB::beginTransaction();

                // Create the student badge record
                $studentBadge = StudentBadge::create([
                    'user_id' => $userId,
                    'badge_id' => $badge->id,
                    'earned_at' => now(),
                ]);

                // Send email notification
                $user = User::find($userId);

                if ($user) {
                    try {
                        Mail::to($user->email)->queue(new BadgeEarnedMail(
                            studentName: $user->profile?->first_name ?? $user->email,
                            badgeName: $badge->name,
                            badgeDescription: $badge->description,
                            badgeImageUrl: $badge->badge_image_url,
                        ));

                        // Mark as notified
                        $studentBadge->update(['notified_at' => now()]);
                    } catch (\Exception $e) {
                        Log::warning('Failed to send badge earned email: ' . $e->getMessage(), [
                            'user_id' => $userId,
                            'badge_id' => $badge->id,
                        ]);
                    }
                }

                DB::commit();

                $newlyEarned[] = [
                    'id' => $badge->id,
                    'name' => $badge->name,
                    'description' => $badge->description,
                    'badge_image_url' => $badge->badge_image_url,
                    'sequence_threshold' => $badge->sequence_threshold,
                    'threshold_type' => $badge->threshold_type,
                    'earned_at' => $studentBadge->earned_at,
                ];

            } catch (\Exception $e) {
                DB::rollBack();
                Log::error('Failed to award badge: ' . $e->getMessage(), [
                    'user_id' => $userId,
                    'badge_id' => $badge->id,
                ]);
            }
        }

        return $newlyEarned;
    }

    /**
     * Get badges the student has earned.
     *
     * @param string $userId
     * @return Collection
     */
    public function getEarnedBadges(string $userId): Collection
    {
        return StudentBadge::where('user_id', $userId)
            ->with('badge')
            ->orderBy('earned_at', 'desc')
            ->get()
            ->map(function ($studentBadge) {
                $badge = $studentBadge->badge;
                return [
                    'id' => $badge->id,
                    'name' => $badge->name,
                    'description' => $badge->description,
                    'badge_image_url' => $badge->badge_image_url,
                    'sequence_threshold' => $badge->sequence_threshold,
                    'threshold_type' => $badge->threshold_type,
                    'earned' => true,
                    'earned_at' => $studentBadge->earned_at,
                ];
            });
    }

    /**
     * Get all active badges available for earning.
     *
     * @return Collection
     */
    public function getAvailableBadges(): Collection
    {
        return $this->badgeRepository->getActiveBadges();
    }
}
