<?php

namespace App\Services\Contracts;

use App\Models\Question;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;

interface IQuestionService
{
    /**
     * List questions with optional filters, search, sorting and pagination.
     *
     * @param array $filters
     * @param int|null $perPage
     * @param int|null $page
     * @param string|null $keyword
     * @param string|null $sortField
     * @param string $sortOrder
     * @return LengthAwarePaginator|Collection
     */
    public function listQuestions(
        array $filters = [],
        ?int $perPage = null,
        ?int $page = null,
        ?string $keyword = null,
        ?string $sortField = null,
        string $sortOrder = 'asc'
    ): LengthAwarePaginator|Collection;

    /**
     * Find a question by ID.
     *
     * @param string $id
     * @return Question|null
     */
    public function findById(string $id): ?Question;

    /**
     * Create a new question with answers.
     *
     * @param array $data
     * @return Question
     */
    public function createWithAnswers(array $data): Question;

    /**
     * Update an existing question.
     *
     * @param string $id
     * @param array $data
     * @return bool
     */
    public function update(string $id, array $data): bool;

    /**
     * Delete a question.
     *
     * @param string $id
     * @return bool
     */
    public function delete(string $id): bool;
}
