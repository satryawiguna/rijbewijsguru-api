<?php

namespace App\Repositories;

use App\Models\Exam;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use App\Repositories\Contracts\IExamRepository;

class ExamRepository implements IExamRepository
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
    ): LengthAwarePaginator|Collection
    {
        $query = Exam::query();

        // Apply filters
        if (isset($filters['category_id'])) {
            $query->where('category_id', $filters['category_id']);
        }

        if (isset($filters['source'])) {
            $query->where('source', $filters['source']);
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
            $query->orderBy('sequence', 'asc')->orderBy('created_at', 'desc'); // default sorting
        }

        // Return paginated or all results based on parameters
        if ($perPage !== null && $page !== null) {
            return $query->paginate($perPage, ['*'], 'page', $page);
        }

        return $query->get();
    }

    /**
     * Find an exam by ID.
     *
     * @param int $id
     * @return Exam|null
     */
    public function findById(int $id): ?Exam
    {
        return Exam::find($id);
    }

    /**
     * Find an exam by name.
     *
     * @param string $name
     * @return Exam|null
     */
    public function findByName(string $name): ?Exam
    {
        return Exam::where('name', $name)->first();
    }

    /**
     * Create a new exam.
     *
     * @param array $data
     * @return Exam
     */
    public function create(array $data): Exam
    {
        return Exam::create($data);
    }

    /**
     * Update an existing exam.
     * Bypasses the builtInOnly global scope so admin can update any exam.
     *
     * @param int $id
     * @param array $data
     * @return Exam|null Returns the updated exam, or null if not found
     */
    public function update(int $id, array $data): ?Exam
    {
        $exam = Exam::withoutGlobalScope('builtInOnly')->find($id);
        if (!$exam) {
            return null;
        }

        $exam->update($data);

        return $exam->fresh();
    }

    /**
     * Delete an exam.
     *
     * @param int $id
     * @return bool
     */
    public function delete(int $id): bool
    {
        $exam = $this->findById($id);
        if (!$exam) {
            return false;
        }

        return $exam->delete();
    }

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
    ): LengthAwarePaginator|Collection
    {
        $query = Exam::query()->published()->withTranslations();

        // Apply filters
        if (isset($filters['category_id'])) {
            $query->where('category_id', $filters['category_id']);
        }

        if (isset($filters['source'])) {
            $query->where('source', $filters['source']);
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
            $query->orderBy('sequence', 'asc')->orderBy('created_at', 'desc'); // default sorting
        }

        // Return paginated or all results based on parameters
        if ($perPage !== null && $page !== null) {
            return $query->paginate($perPage, ['*'], 'page', $page);
        }

        return $query->get();
    }

    /**
     * Find a published exam by ID.
     * Returns the exam only if published=true.
     *
     * @param int $id
     * @return Exam|null
     */
    public function findPublishedById(int $id): ?Exam
    {
        return Exam::query()->published()->find($id);
    }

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
    ): LengthAwarePaginator|Collection
    {
        $query = Exam::query()
            ->withTranslations()
            ->published() // Filter only published exams for students
            ->with(['category', 'category.translations'])
            ->withCount('questions')
            ->with(['studentExams' => function ($query) use ($userId) {
                $query->where('user_id', $userId)
                    ->withCount(['studentAnswers as correct_answer_count' => function ($q) {
                        $q->where('result', true);
                    }])
                    ->orderBy('taken_end_date', 'desc');
            }]);

        // Exclude locked exams: exams with sequence > 1 where student hasn't taken ALL previous exams (globally)
        // The logic matches hasPreviousExamsTaken which checks all exams with lower sequence globally
        // Student can proceed to next exam even if they FAILED the previous one
        // Note: Exams with sequence 0 are not part of the sequential progression (they're available immediately)
        // Show exams where:
        // 1. Student has already started/completed (has studentExams) - includes ONGOING, PASSED, FAILED
        // 2. OR sequence is 0 or 1 (first exam or non-sequential)
        // 3. OR all previous exams (by sequence, excluding sequence 0) have been attempted (PASSED or FAILED)
        $query->where(function ($q) use ($userId) {
            $q->whereHas('studentExams', function ($subQuery) use ($userId) {
                // Include exams where student has already started (ONGOING, PASSED, FAILED)
                $subQuery->where('user_id', $userId);
            })
            ->orWhere('sequence', '<=', 1) // First exam or non-sequential (sequence 0)
            ->orWhereRaw('(
                SELECT COUNT(DISTINCT e.id)
                FROM exams e
                WHERE e.sequence < exams.sequence
                AND e.sequence > 0
            ) = (
                SELECT COUNT(DISTINCT se.exam_id)
                FROM student_exam se
                WHERE se.user_id = ?
                AND se.exam_id IN (
                    SELECT e2.id
                    FROM exams e2
                    WHERE e2.sequence < exams.sequence
                    AND e2.sequence > 0
                )
                AND se.status IN (\'PASSED\', \'FAILED\')
            )', [$userId]);
        });

        // Apply filters
        if (isset($filters['category_id'])) {
            $query->where('category_id', $filters['category_id']);
        }

        if (isset($filters['source'])) {
            $query->where('source', $filters['source']);
        }

        // Filter by sequence (used for demo users)
        if (isset($filters['sequence'])) {
            $query->where('sequence', $filters['sequence']);
        }

        // Filter by has_student_exam
        if (isset($filters['has_student_exam'])) {
            if ($filters['has_student_exam'] === true || $filters['has_student_exam'] === 'true' || $filters['has_student_exam'] === '1') {
                $query->whereHas('studentExams', function ($q) use ($userId) {
                    $q->where('user_id', $userId);
                });
            } elseif ($filters['has_student_exam'] === false || $filters['has_student_exam'] === 'false' || $filters['has_student_exam'] === '0') {
                $query->whereDoesntHave('studentExams', function ($q) use ($userId) {
                    $q->where('user_id', $userId);
                });
            }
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
            $query->orderBy('sequence', 'asc')->orderBy('created_at', 'desc'); // default sorting
        }

        // Return paginated or all results based on parameters
        if ($perPage !== null && $page !== null) {
            return $query->paginate($perPage, ['*'], 'page', $page);
        }

        return $query->get();
    }
}
