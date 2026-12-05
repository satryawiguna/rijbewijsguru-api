<?php

namespace App\Repositories\Contracts;

use App\Models\Category;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;

interface ICategoryRepository
{
    /**
     * List categories with optional filters, search, sorting and pagination.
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
    public function listCategories(
        array $filters = [],
        ?int $perPage = null,
        ?int $page = null,
        ?string $keyword = null,
        ?string $sortField = null,
        string $sortOrder = 'asc'
    ): LengthAwarePaginator|Collection;

    /**
     * Find a category by ID.
     *
     * @param int $id
     * @return Category|null
     */
    public function findById(int $id): ?Category;

    /**
     * Find a category by name.
     *
     * @param string $name
     * @return Category|null
     */
    public function findByName(string $name): ?Category;

    /**
     * Create a new category.
     *
     * @param array $data
     * @return Category
     */
    public function create(array $data): Category;

    /**
     * Update an existing category.
     *
     * @param int $id
     * @param array $data
     * @return Category|null
     */
    public function update(int $id, array $data): ?Category;

    /**
     * Delete a category.
     *
     * @param int $id
     * @return bool
     */
    public function delete(int $id): bool;

    /**
     * List categories for student dashboard with question and correct answer counts.
     * Returns Collection when pagination is disabled, LengthAwarePaginator when enabled.
     * Counts only questions from exams taken by the student, not all questions in the category.
     *
     * @param string $studentId
     * @param array $filters
     * @param int|null $perPage
     * @param int|null $page
     * @param string|null $keyword
     * @param string|null $sortField
     * @param string $sortOrder
     * @return LengthAwarePaginator|Collection
     */
    public function listCategoriesForStudent(
        string $studentId,
        array $filters = [],
        ?int $perPage = null,
        ?int $page = null,
        ?string $keyword = null,
        ?string $sortField = null,
        string $sortOrder = 'asc'
    ): LengthAwarePaginator|Collection;

    /**
     * Get the 3 weakest categories for a student based on correct answer percentage.
     * Returns categories where the student has the lowest success rate.
     * Includes only categories where the student has attempted questions.
     *
     * @param string $studentId
     * @return Collection Returns collection with category name, question_count, correct_answer_count, and percentage
     */
    public function getWeakestCategories(string $studentId): Collection;
}
