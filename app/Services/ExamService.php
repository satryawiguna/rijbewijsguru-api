<?php

namespace App\Services;

use App\Models\Exam;
use App\Models\PartnerStudent;
use App\Models\Subscription;
use Carbon\Carbon;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;
use App\Services\Contracts\IExamService;
use App\Repositories\Contracts\IStudentExamRepository;
use App\Repositories\Contracts\IExamRepository;

class ExamService implements IExamService
{
    protected IExamRepository $examRepository;
    protected IStudentExamRepository $studentExamRepository;

    public function __construct(IExamRepository $examRepository, IStudentExamRepository $studentExamRepository)
    {
        $this->examRepository = $examRepository;
        $this->studentExamRepository = $studentExamRepository;
    }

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
        return $this->examRepository->listExams($filters, $perPage, $page, $keyword, $sortField, $sortOrder);
    }

    /**
     * Find an exam by ID.
     *
     * @param int $id
     * @return Exam|null
     */
    public function findById(int $id): ?Exam
    {
        return $this->examRepository->findById($id);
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
        return $this->examRepository->listPublishedExams($filters, $perPage, $page, $keyword, $sortField, $sortOrder);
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
        return $this->examRepository->findPublishedById($id);
    }

    /**
     * Create a new exam.
     *
     * @param array $data
     * @return Exam
     */
    public function create(array $data): Exam
    {
        $exam = $this->examRepository->create($data);

        // Always persist a translation record for the current locale
        $currentLocale = app()->getLocale();
        if (!empty($data['name'])) {
            $exam->setTranslation('name', $currentLocale, $data['name']);
        }
        if (!empty($data['description'])) {
            $exam->setTranslation('description', $currentLocale, $data['description']);
        }

        return $exam;
    }

    /**
     * Update an existing exam.
     *
     * @param int $id
     * @param array $data
     * @return ?Exam
     */
    public function update(int $id, array $data): ?Exam
    {
        $exam = $this->examRepository->findById($id);
        if (!$exam) {
            return null;
        }

        $currentLocale = app()->getLocale();
        $translatableFields = $exam->translatableFields();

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
            $exam->update($nonTranslatableData);
        }

        // For default locale: also update translatable fields on the main table
        if (\App\Traits\Translatable::isDefaultLocale($currentLocale) && !empty($translatableData)) {
            $exam->update($translatableData);
        }

        // Always persist translation records for the current locale
        foreach ($translatableData as $field => $value) {
            if (!empty($value)) {
                $exam->setTranslation($field, $currentLocale, $value);
            }
        }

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
        return $this->examRepository->delete($id);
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
        // Determine whether the student has an active subscription (own or via partner).
        // Demo users (no subscription / no active partner_student) may only see sequence-1 exams.
        $hasSubscription = Subscription::where('user_id', $userId)
            ->where('status', 'active')
            ->where(function ($q) {
                $q->whereNull('end_date')->orWhere('end_date', '>', Carbon::now());
            })
            ->exists();

        if (!$hasSubscription) {
            $partnerStudent = PartnerStudent::where('student_id', $userId)
                ->where('status', 'ACTIVE')
                ->first();
            if ($partnerStudent) {
                $hasSubscription = Subscription::where('user_id', $partnerStudent->partner_id)
                    ->where('status', 'ACTIVE')
                    ->exists();
            }
        }

        // For demo users restrict results to sequence 1 only
        if (!$hasSubscription) {
            $filters['sequence'] = 1;
        }

        $result = $this->examRepository->listExamsForStudent($userId, $filters, $perPage, $page, $keyword, $sortField, $sortOrder);

        // Normalize to a collection of Exam models to enrich with computed student status
        $items = $result instanceof \Illuminate\Contracts\Pagination\LengthAwarePaginator
            ? collect($result->items())
            : $result;

        if ($items->isEmpty()) {
            return $result;
        }

        // Collect exam IDs for batch lookups
        $examIds = $items->pluck('id')->all();

        // Batch fetch status flags
        $ongoingIds = collect($this->studentExamRepository->getOngoingExamIds($userId, $examIds))->flip();
        $passedIds = collect($this->studentExamRepository->getPassedExamIds($userId, $examIds))->flip();
        $failedIds = collect($this->studentExamRepository->getFailedExamIds($userId, $examIds))->flip();

        // Compute per-exam status with precedence: ONGOING > PASSED > FAILED > OPEN/LOCKED
        foreach ($items as $exam) {
            $status = null;

            if ($ongoingIds->has($exam->id)) {
                $status = 'ONGOING';
            } elseif ($passedIds->has($exam->id)) {
                $status = 'PASSED';
            } elseif ($failedIds->has($exam->id) && !$passedIds->has($exam->id) && !$ongoingIds->has($exam->id)) {
                $status = 'FAILED';
            } else {
                // Determine OPEN or LOCKED based on previous exams taken within the same category
                if (($exam->sequence ?? 0) <= 1) {
                    $status = 'OPEN';
                } else {
                    $hasPrevTaken = $this->studentExamRepository->hasPreviousExamsTaken($userId, (int) $exam->category_id, (int) $exam->sequence);
                    $status = $hasPrevTaken ? 'OPEN' : 'LOCKED';
                }
            }

            // Attach computed status to the model for resource serialization
            $exam->setAttribute('student_status', $status);
        }

        // If paginated, replace paginator items with enriched items
        if ($result instanceof \Illuminate\Contracts\Pagination\LengthAwarePaginator) {
            // Update the underlying items array
            $result->setCollection($items);
        }

        return $result;
    }
}
