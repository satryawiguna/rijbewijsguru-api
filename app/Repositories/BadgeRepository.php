<?php

namespace App\Repositories;

use App\Models\Badge;
use App\Repositories\Contracts\IBadgeRepository;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;

class BadgeRepository implements IBadgeRepository
{
    /**
     * List all badges with optional filters and pagination.
     *
     * @param array $filters
     * @param int|null $perPage
     * @param int|null $page
     * @return LengthAwarePaginator|Collection
     */
    public function listBadges(array $filters = [], ?int $perPage = null, ?int $page = null): LengthAwarePaginator|Collection
    {
        $query = Badge::query();

        // Apply filters
        if (isset($filters['is_active'])) {
            $query->where('is_active', $filters['is_active']);
        }

        if (isset($filters['required_to_pass'])) {
            $query->where('required_to_pass', $filters['required_to_pass']);
        }

        if (isset($filters['threshold_type'])) {
            $query->where('threshold_type', $filters['threshold_type']);
        }

        $query->orderBy('sequence_threshold', 'asc');

        if ($perPage !== null && $page !== null) {
            return $query->paginate($perPage, ['*'], 'page', $page);
        }

        return $query->get();
    }

    /**
     * Find a badge by ID.
     *
     * @param string $id
     * @return Badge|null
     */
    public function findById(string $id): ?Badge
    {
        return Badge::find($id);
    }

    /**
     * Find active badges by exam count threshold.
     *
     * @param int $threshold
     * @param bool $requiredToPass
     * @return Collection
     */
    public function findActiveByThreshold(int $threshold, bool $requiredToPass): Collection
    {
        return Badge::where('is_active', true)
            ->where('threshold_type', 'exam_count')
            ->where('sequence_threshold', '<=', $threshold)
            ->where('required_to_pass', $requiredToPass)
            ->orderBy('sequence_threshold', 'asc')
            ->get();
    }

    /**
     * Find active sequence-based badges for a given exam sequence.
     *
     * @param int $examSequence
     * @param bool $requiredToPass
     * @return Collection
     */
    public function findActiveByExamSequence(int $examSequence, bool $requiredToPass): Collection
    {
        return Badge::where('is_active', true)
            ->where('threshold_type', 'sequence')
            ->where('sequence_threshold', $examSequence)
            ->where('required_to_pass', $requiredToPass)
            ->orderBy('sequence_threshold', 'asc')
            ->get();
    }

    /**
     * Get all active badges.
     *
     * @return Collection
     */
    public function getActiveBadges(): Collection
    {
        return Badge::where('is_active', true)
            ->orderBy('sequence_threshold', 'asc')
            ->get();
    }

    /**
     * Create a new badge.
     *
     * @param array $data
     * @return Badge
     */
    public function create(array $data): Badge
    {
        $data['id'] = $data['id'] ?? (string) Str::uuid();
        return Badge::create($data);
    }

    /**
     * Update an existing badge.
     *
     * @param string $id
     * @param array $data
     * @return Badge|null
     */
    public function update(string $id, array $data): ?Badge
    {
        $badge = $this->findById($id);
        if (!$badge) {
            return null;
        }
        $badge->update($data);
        return $badge;
    }

    /**
     * Delete a badge.
     *
     * @param string $id
     * @return bool
     */
    public function delete(string $id): bool
    {
        $badge = $this->findById($id);
        if (!$badge) {
            return false;
        }
        return $badge->delete();
    }
}
