<?php

namespace App\Repositories;

use App\Models\Question;
use App\Repositories\Contracts\IQuestionRepository;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Log;

class QuestionRepository implements IQuestionRepository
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
    ): LengthAwarePaginator|Collection
    {
        $query = Question::query()->with(['answers', 'exam', 'category', 'category.translations']);

        // Apply filters
        if (isset($filters['exam_id'])) {
            $query->where('exam_id', $filters['exam_id']);
        }

        if (isset($filters['category_id'])) {
            $query->where('category_id', $filters['category_id']);
        }

        if (isset($filters['type'])) {
            $query->where('type', $filters['type']);
        }

        if (isset($filters['source_type'])) {
            $query->where('source_type', $filters['source_type']);
        }

        // Apply search/keyword filter
        if ($keyword) {
            $query->where(function ($q) use ($keyword) {
                $q->where('question_text', 'like', "%{$keyword}%")
                  ->orWhere('explanation', 'like', "%{$keyword}%");
            });
        }

        // Apply sorting
        if ($sortField) {
            $query->orderBy($sortField, $sortOrder);
        } else {
            $query->orderBy('sequence', 'asc')->orderBy('created_at', 'desc');
        }

        // Return paginated or all results
        if ($perPage !== null && $page !== null) {
            return $query->paginate($perPage, ['*'], 'page', $page);
        }

        return $query->get();
    }

    /**
     * Find a question by ID.
     *
     * @param string $id
     * @return Question|null
     */
    public function findById(string $id, bool $withoutGlobalScope = false): ?Question
    {
        $query = Question::with(['answers', 'exam', 'category', 'category.translations']);
        
        if ($withoutGlobalScope) {
            $query->withoutGlobalScope('builtInOnly');
        }
        
        return $query->find($id);
    }

    /**
     * Create a new question.
     *
     * @param array $data
     * @return Question
     */
    public function create(array $data): Question
    {
        return Question::create($data);
    }

    /**
     * Update an existing question.
     *
     * @param string $id
     * @param array $data
     * @return bool
     */
    public function update(string $id, array $data): bool
    {
        $question = Question::withoutGlobalScope('builtInOnly')->find($id);
        
        if (!$question) {
            Log::error('QuestionRepository: Question not found', ['id' => $id]);
            return false;
        }
        
        Log::info('QuestionRepository Before Update', [
            'question_id' => $id,
            'current_data' => $question->toArray(),
            'update_data' => $data
        ]);

        $result = $question->update($data);
        
        Log::info('QuestionRepository After Update', [
            'question_id' => $id,
            'result' => $result,
            'updated_data' => $question->fresh()->toArray()
        ]);
        
        return $result;
    }

    /**
     * Delete a question.
     *
     * @param string $id
     * @return bool
     */
    public function delete(string $id): bool
    {
        $question = Question::find($id);
        
        if (!$question) {
            return false;
        }

        return $question->delete();
    }
}
