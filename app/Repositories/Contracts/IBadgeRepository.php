<?php

namespace App\Repositories\Contracts;

use App\Models\Badge;
use Illuminate\Support\Collection;

interface IBadgeRepository
{
    /**
     * List all badges with optional filters and pagination.
     *
     * @param array $filters
     * @param int|null $perPage
     * @param int|null $page
     * @return \Illuminate\Contracts\Pagination\LengthAwarePaginator|Collection
     */
    public function listBadges(array $filters = [], ?int $perPage = null, ?int $page = null);

    /**
     * Find a badge by ID.
     *
     * @param string $id
     * @return Badge|null
     */
    public function findById(string $id): ?Badge;

    /**
     * Find active badges by exam count threshold.
     *
     * @param int $threshold
     * @param bool $requiredToPass
     * @return Collection
     */
    public function findActiveByThreshold(int $threshold, bool $requiredToPass): Collection;

    /**
     * Find active sequence-based badges for a given exam sequence.
     *
     * @param int $examSequence
     * @param bool $requiredToPass
     * @return Collection
     */
    public function findActiveByExamSequence(int $examSequence, bool $requiredToPass): Collection;

    /**
     * Get all active badges.
     *
     * @return Collection
     */
    public function getActiveBadges(): Collection;

    /**
     * Create a new badge.
     *
     * @param array $data
     * @return Badge
     */
    public function create(array $data): Badge;

    /**
     * Update an existing badge.
     *
     * @param string $id
     * @param array $data
     * @return Badge|null
     */
    public function update(string $id, array $data): ?Badge;

    /**
     * Delete a badge.
     *
     * @param string $id
     * @return bool
     */
    public function delete(string $id): bool;
}
