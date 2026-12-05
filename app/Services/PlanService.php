<?php

namespace App\Services;

use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;
use App\Services\Contracts\IPlanService;
use App\Repositories\Contracts\IPlanRepository;

class PlanService implements IPlanService
{
    protected IPlanRepository $planRepository;

    public function __construct(IPlanRepository $planRepository)
    {
        $this->planRepository = $planRepository;
    }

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
    ): LengthAwarePaginator|Collection
    {
        return $this->planRepository->listPlans($filters, $perPage, $page, $keyword, $sortField, $sortOrder);
    }

    /**
     * Get a plan by ID.
     *
     * @param string $id
     * @return \App\Models\Plan|null
     */
    public function getPlanById(string $id): ?\App\Models\Plan
    {
        return $this->planRepository->findById($id);
    }
}