<?php

namespace App\Repositories;

use App\Models\Plan;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;
use App\Repositories\Contracts\IPlanRepository;

class PlanRepository implements IPlanRepository
{
    /**
     * List plans with optional filters, search, sorting and pagination.
     * Returns Collection when pagination is disabled, LengthAwarePaginator when enabled.
     *
     * @param array $filters
     * @param int|null $perPage
     * @param int|null $page
     * @param string|null $keyword
     * @param string|null $sortField
     * @param string $sortOrder
     * @return LengthAwarePaginator|Collection
     */
    public function listPlans(
        array $filters = [], 
        ?int $perPage = null, 
        ?int $page = null, 
        ?string $keyword = null,
        ?string $sortField = null,
        string $sortOrder = 'asc'
    ): LengthAwarePaginator|\Illuminate\Support\Collection
    {
        $query = Plan::query();

        // Apply filters
        if (isset($filters['status'])) {
            $query->where('status', $filters['status']);
        }

        if (isset($filters['type'])){
            $query->where('type', $filters['type']);
        }

        // Apply search/keyword filter
        if ($keyword) {
            $query->where(function ($q) use ($keyword) {
                $q->where('name', 'like', "%{$keyword}%")
                  ->orWhere('description', 'like', "%{$keyword}%");
            });
        }

        // Apply sorting
        if ($sortField) {
            $query->orderBy($sortField, $sortOrder);
        } else {
            $query->orderBy('created_at', 'desc'); // default sorting
        }

        // Return paginated or all results based on parameters
        if ($perPage !== null && $page !== null) {
            return $query->paginate($perPage, ['*'], 'page', $page);
        }

        return $query->get();
    }

    /**
     * Find a plan by ID.
     *
     * @param string $id
     * @return Plan|null
     */
    public function findById(string $id): ?Plan
    {
        return Plan::find($id);
    }

    /**
     * Create a new plan.
     *
     * @param array $data
     * @return Plan
     */
    public function create(array $data): Plan
    {
        return Plan::create($data);
    }
}