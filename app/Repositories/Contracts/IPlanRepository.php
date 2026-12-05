<?php

namespace App\Repositories\Contracts;

use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;

interface IPlanRepository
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
    ): LengthAwarePaginator|Collection;
    
    /**
     * Find a plan by ID.
     *
     * @param string $id
     * @return \App\Models\Plan|null
     */
    public function findById(string $id): ?\App\Models\Plan;

    /**
     * Create a new plan.
     *
     * @param array $data
     * @return \App\Models\Plan
     */
    public function create(array $data): \App\Models\Plan;
}