<?php

namespace App\Services;

use App\Models\Category;
use App\Services\Contracts\ICategoryService;
use App\Repositories\Contracts\ICategoryRepository;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;

class CategoryService implements ICategoryService
{
    protected ICategoryRepository $categoryRepository;

    public function __construct(ICategoryRepository $categoryRepository)
    {
        $this->categoryRepository = $categoryRepository;
    }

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
    ): LengthAwarePaginator|Collection
    {
        return $this->categoryRepository->listCategories($filters, $perPage, $page, $keyword, $sortField, $sortOrder);
    }

    /**
     * Find a category by ID.
     *
     * @param int $id
     * @return Category|null
     */
    public function findById(int $id): ?Category
    {
        return $this->categoryRepository->findById($id);
    }

    /**
     * Create a new category.
     *
     * @param array $data
     * @return Category
     */
    public function create(array $data): Category
    {
        $category = $this->categoryRepository->create($data);

        // Always persist a translation record for the current locale
        $currentLocale = app()->getLocale();
        if (!empty($data['name'])) {
            $category->setTranslation('name', $currentLocale, $data['name']);
        }
        if (!empty($data['description'])) {
            $category->setTranslation('description', $currentLocale, $data['description']);
        }

        return $category;
    }

    /**
     * Update an existing category.
     *
     * @param int $id
     * @param array $data
     * @return Category|null
     */
    public function update(int $id, array $data): ?Category
    {
        $category = $this->categoryRepository->findById($id);
        if (!$category) {
            return null;
        }

        $currentLocale = app()->getLocale();
        $translatableFields = $category->translatableFields();

        // Separate translatable from non-translatable fields
        $translatableData = [];
        $nonTranslatableData = [];
        foreach ($data as $key => $value) {
            if (in_array($key, $translatableFields)) {
                $translatableData[$key] = $value;
            } else {
                $nonTranslatableData[$key] = $value;
            }
        }

        // Update non-translatable fields on the main table
        if (!empty($nonTranslatableData)) {
            $category->update($nonTranslatableData);
        }

        // For default locale: also update translatable fields on the main table
        if (\App\Traits\Translatable::isDefaultLocale($currentLocale) && !empty($translatableData)) {
            $category->update($translatableData);
        }

        // Always persist translation records for the current locale
        foreach ($translatableData as $field => $value) {
            if (!empty($value)) {
                $category->setTranslation($field, $currentLocale, $value);
            }
        }

        return $category->fresh();
    }

    /**
     * Delete a category.
     *
     * @param int $id
     * @return bool
     */
    public function delete(int $id): bool
    {
        return $this->categoryRepository->delete($id);
    }

    /**
     * List categories for student dashboard with question and correct answer counts.
     * Returns Collection when pagination is disabled, LengthAwarePaginator when enabled.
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
    ): LengthAwarePaginator|Collection
    {
        return $this->categoryRepository->listCategoriesForStudent(
            $studentId,
            $filters,
            $perPage,
            $page,
            $keyword,
            $sortField,
            $sortOrder
        );
    }

    /**
     * Get the 3 weakest categories for a student based on correct answer percentage.
     *
     * @param string $studentId
     * @return Collection
     */
    public function getWeakestCategories(string $studentId): Collection
    {
        return $this->categoryRepository->getWeakestCategories($studentId);
    }
}
