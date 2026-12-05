<?php

namespace App\Repositories\Contracts;

use App\Models\Exam;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;

interface IExamRepository
{
    /**
     * List exams with optional filters, search, sorting and pagination.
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
    public function listExams(
        array $filters = [], 
        ?int $perPage = null, 
        ?int $page = null, 
        ?string $keyword = null,
        ?string $sortField = null,
        string $sortOrder = 'asc'
    ): LengthAwarePaginator|Collection;

    /**
     * Find an exam by ID.
     *
     * @param int $id
     * @return Exam|null
     */
    public function findById(int $id): ?Exam;

    /**
     * List published exams with optional filters, search, sorting and pagination.
     * Returns Collection when pagination is disabled, LengthAwarePaginator when enabled.
     * Only exams with published=true are returned.
     *
     * @param array $filters
     * @param int|null $perPage
     * @param int|null $page
     * @param string|null $keyword
     * @param string|null $sortField
     * @param string $sortOrder
     * @return LengthAwarePaginator|Collection
     */
    public function listPublishedExams(
        array $filters = [],
        ?int $perPage = null,
        ?int $page = null,
        ?string $keyword = null,
        ?string $sortField = null,
        string $sortOrder = 'asc'
    ): LengthAwarePaginator|Collection;

    /**
     * Find a published exam by ID.
     * Returns the exam only if published=true.
     *
     * @param int $id
     * @return Exam|null
     */
    public function findPublishedById(int $id): ?Exam;

    /**
     * Find an exam by name.
     *
     * @param string $name
     * @return Exam|null
     */
    public function findByName(string $name): ?Exam;

    /**
     * Create a new exam.
     *
     * @param array $data
     * @return Exam
     */
    public function create(array $data): Exam;

    /**
     * Update an existing exam.
     *
     * @param int $id
     * @param array $data
     * @return Exam|null Returns the updated exam, or null if not found
     */
    public function update(int $id, array $data): ?Exam;

    /**
     * Delete an exam.
     *
     * @param int $id
     * @return bool
     */
    public function delete(int $id): bool;

    /**
     * List exams for a specific student with student exam data.
     * Returns Collection when pagination is disabled, LengthAwarePaginator when enabled.
     *
     * @param string $userId
     * @param array $filters
     * @param int|null $perPage
     * @param int|null $page
     * @param string|null $keyword
     * @param string|null $sortField
     * @param string $sortOrder
     * @return LengthAwarePaginator|Collection
     */
    public function listExamsForStudent(
        string $userId,
        array $filters = [], 
        ?int $perPage = null, 
        ?int $page = null, 
        ?string $keyword = null,
        ?string $sortField = null,
        string $sortOrder = 'asc'
    ): LengthAwarePaginator|Collection;
}