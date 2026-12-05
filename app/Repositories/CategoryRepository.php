<?php

namespace App\Repositories;

use App\Models\Category;
use App\Repositories\Contracts\ICategoryRepository;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class CategoryRepository implements ICategoryRepository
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
    ): LengthAwarePaginator|\Illuminate\Support\Collection
    {
        $query = Category::query();

        // Apply filters
        if (isset($filters['type'])) {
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
     * Find a category by ID.
     *
     * @param int $id
     * @return Category|null
     */
    public function findById(int $id): ?Category
    {
        return Category::find($id);
    }

    /**
     * Find a category by name.
     *
     * @param string $name
     * @return Category|null
     */
    public function findByName(string $name): ?Category
    {
        return Category::where('name', $name)->first();
    }

    /**
     * Create a new category.
     *
     * @param array $data
     * @return Category
     */
    public function create(array $data): Category
    {
        return Category::create($data);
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
        $category = $this->findById($id);

        if (!$category) {
            return null;
        }

        $category->update($data);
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
        $category = $this->findById($id);

        if (!$category) {
            return false;
        }

        return $category->delete();
    }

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
    ): LengthAwarePaginator|Collection
    {
        $query = Category::query()
            ->withTranslations()
            // Count only questions from exams taken by the student
            ->addSelect(['questions_count' => DB::table('questions')
                ->selectRaw('COUNT(DISTINCT questions.id)')
                ->join('exams', 'questions.exam_id', '=', 'exams.id')
                ->join('student_exam', 'exams.id', '=', 'student_exam.exam_id')
                ->whereColumn('questions.category_id', 'categories.id')
                ->where('student_exam.user_id', $studentId)
                ->whereNull('questions.deleted_at')
                ->whereNull('exams.deleted_at')
            ])
            // Count correct answers from exams taken by the student
            ->addSelect(['correct_answer_count' => DB::table('questions')
                ->selectRaw('COUNT(DISTINCT questions.id)')
                ->join('exams', 'questions.exam_id', '=', 'exams.id')
                ->join('student_exam', 'exams.id', '=', 'student_exam.exam_id')
                ->join('student_answers', function ($join) {
                    $join->on('questions.id', '=', 'student_answers.question_id')
                         ->on('student_exam.id', '=', 'student_answers.student_exam_id');
                })
                ->whereColumn('questions.category_id', 'categories.id')
                ->where('student_exam.user_id', $studentId)
                ->where('student_answers.result', true)
                ->whereNull('questions.deleted_at')
                ->whereNull('exams.deleted_at')
            ]);

        // Apply filters
        if (isset($filters['type'])) {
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
     * Get the 3 weakest categories for a student based on correct answer percentage.
     * Returns categories where the student has the lowest success rate.
     * Includes only categories where the student has attempted questions.
     *
     * @param string $studentId
     * @return Collection
     */
    public function getWeakestCategories(string $studentId): Collection
    {
        $categories = Category::query()
            ->withTranslations()
            ->select(['categories.id', 'categories.name']) // Explicitly select base columns
            // Count only questions from exams taken by the student
            ->addSelect(['questions_count' => DB::table('questions')
                ->selectRaw('COUNT(DISTINCT questions.id)')
                ->join('exams', 'questions.exam_id', '=', 'exams.id')
                ->join('student_exam', 'exams.id', '=', 'student_exam.exam_id')
                ->whereColumn('questions.category_id', 'categories.id')
                ->where('student_exam.user_id', $studentId)
                ->whereNull('questions.deleted_at')
                ->whereNull('exams.deleted_at')
            ])
            // Count correct answers from exams taken by the student
            ->addSelect(['correct_answer_count' => DB::table('questions')
                ->selectRaw('COUNT(DISTINCT questions.id)')
                ->join('exams', 'questions.exam_id', '=', 'exams.id')
                ->join('student_exam', 'exams.id', '=', 'student_exam.exam_id')
                ->join('student_answers', function ($join) {
                    $join->on('questions.id', '=', 'student_answers.question_id')
                         ->on('student_exam.id', '=', 'student_answers.student_exam_id');
                })
                ->whereColumn('questions.category_id', 'categories.id')
                ->where('student_exam.user_id', $studentId)
                ->where('student_answers.result', true)
                ->whereNull('questions.deleted_at')
                ->whereNull('exams.deleted_at')
            ])
            ->get();

        // Calculate percentage and filter out categories with no questions
        $categoriesWithPercentage = $categories
            ->filter(function ($category) {
                return $category->questions_count > 0;
            })
            ->map(function ($category) {
                $percentage = $category->questions_count > 0 
                    ? round(($category->correct_answer_count / $category->questions_count) * 100, 2)
                    : 0;

                return [
                    'id' => $category->id,
                    'name' => $category->name,
                    'question_count' => (int) $category->questions_count,
                    'correct_answer_count' => (int) $category->correct_answer_count,
                    'percentage' => round($percentage),
                ];
            })
            // Sort by percentage ascending (lowest percentage = weakest)
            ->sortBy('percentage')
            // Take only the 3 weakest categories
            ->take(3)
            ->values(); // Reset collection keys

        return $categoriesWithPercentage;
    }
}
