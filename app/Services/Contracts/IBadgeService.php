<?php

namespace App\Services\Contracts;

use Illuminate\Support\Collection;

interface IBadgeService
{
    /**
     * Check and award badges based on student's completed exam count or exam sequence.
     *
     * @param string $userId
     * @param int|null $completedExamId The exam ID that was just completed (for sequence-based badges)
     * @return array Array of newly earned badges
     */
    public function checkAndAwardBadges(string $userId, ?int $completedExamId = null): array;

    /**
     * Get badges the student has earned.
     *
     * @param string $userId
     * @return Collection
     */
    public function getEarnedBadges(string $userId): Collection;

    /**
     * Get all active badges available for earning.
     *
     * @return Collection
     */
    public function getAvailableBadges(): Collection;
}
