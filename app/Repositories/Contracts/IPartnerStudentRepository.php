<?php

namespace App\Repositories\Contracts;

use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;

interface IPartnerStudentRepository
{
    /**
     * List partner students with optional filters, search, sorting and pagination.
     *
     * @param string $partnerId
     * @param array $filters
     * @param int|null $perPage
     * @param int|null $page
     * @param string|null $keyword
     * @param string|null $sortField
     * @param string $sortOrder
     * @return LengthAwarePaginator|Collection
     */
    public function listPartnerStudents(
        string $partnerId,
        array $filters = [],
        ?int $perPage = null,
        ?int $page = null,
        ?string $keyword = null,
        ?string $sortField = null,
        string $sortOrder = 'asc'
    ): LengthAwarePaginator|Collection;

    /**
     * Find a partner student by ID.
     *
     * @param string $id
     * @param array $with
     * @return \App\Models\PartnerStudent|null
     */
    public function findById(string $id, array $with = []): ?\App\Models\PartnerStudent;

    /**
     * Find a partner student relationship by partner and student IDs.
     *
     * @param string $partnerId
     * @param string $studentId
     * @return \App\Models\PartnerStudent|null
     */
    public function findByPartnerAndStudent(string $partnerId, string $studentId): ?\App\Models\PartnerStudent;

    /**
     * Create a new partner student relationship.
     *
     * @param array $data
     * @return \App\Models\PartnerStudent
     */
    public function create(array $data): \App\Models\PartnerStudent;

    /**
     * Update an existing partner student relationship.
     *
     * @param string $id
     * @param array $data
     * @return bool
     */
    public function update(string $id, array $data): bool;

    /**
     * Count active partner students for a partner.
     *
     * @param string $partnerId
     * @return int
     */
    public function countActiveStudents(string $partnerId): int;
}
