<?php

namespace App\Services;

use App\Models\Answer;
use App\Models\Question;
use App\Repositories\Contracts\IQuestionRepository;
use App\Services\Contracts\IQuestionService;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class QuestionService implements IQuestionService
{
    protected IQuestionRepository $questionRepository;

    public function __construct(IQuestionRepository $questionRepository)
    {
        $this->questionRepository = $questionRepository;
    }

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
        return $this->questionRepository->listQuestions($filters, $perPage, $page, $keyword, $sortField, $sortOrder);
    }

    /**
     * Find a question by ID.
     *
     * @param string $id
     * @return Question|null
     */
    public function findById(string $id): ?Question
    {
        return $this->questionRepository->findById($id);
    }

    /**
     * Create a new question with answers.
     *
     * @param array $data
     * @return Question
     * @throws \Exception
     */
    public function createWithAnswers(array $data): Question
    {
        return DB::transaction(function () use ($data) {
            // Generate UUID for question
            $questionId = (string) Str::uuid();

            // If sequence is not provided, get the last sequence for this exam and add 1
            if (!isset($data['sequence']) || $data['sequence'] === null) {
                $lastSequence = Question::where('exam_id', $data['exam_id'])
                    ->max('sequence');
                $data['sequence'] = ($lastSequence ?? 0) + 1;
            }

            // Handle file uploads for question
            $imageUrl = null;
            $videoUrl = null;
            
            if (isset($data['image_file']) && $data['image_file']) {
                $imageUrl = $this->handleFileUpload($data['image_file'], 'questions');
            }
            
            if (isset($data['video_file']) && $data['video_file']) {
                $videoUrl = $this->handleFileUpload($data['video_file'], 'questions');
            }

            // Prepare question data
            $questionData = [
                'id' => $questionId,
                'exam_id' => $data['exam_id'],
                'category_id' => $data['category_id'],
                'question_text' => $data['question_text'] ?? '',
                'explanation' => $data['explanation'] ?? null,
                'type' => $data['type'],
                'source_type' => $data['source_type'] ?? 'BUILT_IN',
                'source_id' => $data['source_id'] ?? null,
                'image_url' => $imageUrl,
                'video_url' => $videoUrl,
                'sequence' => $data['sequence'],
            ];

            // Create the question
            $question = $this->questionRepository->create($questionData);

            // Always persist a translation record for the current locale
            $currentLocale = app()->getLocale();
            if (!empty($data['question_text'])) {
                $question->setTranslation('question_text', $currentLocale, $data['question_text']);
            }
            if (!empty($data['explanation'])) {
                $question->setTranslation('explanation', $currentLocale, $data['explanation']);
            }

            // Create answers based on question type
            if (isset($data['answers']) && is_array($data['answers'])) {
                $this->createAnswersForQuestion($question, $data['answers'], $data['type']);
            }

            // Load relationships
            return $question->load(['answers', 'exam', 'category']);
        });
    }

    /**
     * Create answers for a question based on its type.
     *
     * @param Question $question
     * @param array $answers
     * @param string $questionType
     * @return void
     */
    private function createAnswersForQuestion(Question $question, array $answers, string $questionType): void
    {
        $currentLocale = app()->getLocale();

        foreach ($answers as $index => $answerData) {
            $answerId = (string) Str::uuid();

            // Use the plain string value directly (no locale array resolution)
            $answerDataNorm = array_merge($answerData, ['text' => $answerData['text'] ?? '']);

            // Prepare answer text based on question type
            $answerText = $this->prepareAnswerText($answerDataNorm, $questionType);

            $answer = Answer::create([
                'id' => $answerId,
                'question_id' => $question->id,
                'answer_text' => $answerText,
                'sequence' => $answerData['sequence'] ?? ($index + 1),
                'is_correct' => $answerData['is_correct'] ?? false,
            ]);

            // Always persist a translation record for the current locale
            if (!empty($answerData['text'])) {
                $mainDecoded = json_decode($answerText, true);
                $answer->setTranslation('answer_text', $currentLocale, json_encode(array_merge($mainDecoded, ['text' => $answerData['text']])));
            }
        }
    }

    /**
     * Prepare answer text based on question type.
     *
     * All question types store answer_text as JSON with the same structure.
     * Fields not applicable to certain question types will be null.
     *
     * @param array $answerData
     * @param string $questionType
     * @return string
     */
    private function prepareAnswerText(array $answerData, string $questionType): string
    {
        // Handle file uploads for answer
        $imageUrl = null;
        $videoUrl = null;
        
        if (isset($answerData['image_file']) && $answerData['image_file']) {
            $imageUrl = $this->handleFileUpload($answerData['image_file'], 'answers');
        }
        
        if (isset($answerData['video_file']) && $answerData['video_file']) {
            $videoUrl = $this->handleFileUpload($answerData['video_file'], 'answers');
        }

        // All question types use the same JSON structure
        return json_encode([
            'text' => $answerData['text'] ?? '',
            'image_url' => $imageUrl,
            'video_url' => $videoUrl,
            'x' => $answerData['x'] ?? null,
            'y' => $answerData['y'] ?? null,
            'drop_zone' => $answerData['drop_zone'] ?? null,
            'is_dragable' => $answerData['is_dragable'] ?? null,
        ]);
    }

    /**
     * Update a question.
     *
     * @param string $id
     * @param array $data
     * @return bool
     */
    public function update(string $id, array $data): bool
    {
        \Log::info('QuestionService Update Called', [
            'question_id' => $id,
            'data_keys' => array_keys($data),
            'data' => array_diff_key($data, array_flip(['image_file', 'video_file']))
        ]);
        
        // Handle file uploads for question
        $question = null;
        if (isset($data['image_file']) && $data['image_file']) {
            // Delete old image if exists
            $question = $this->questionRepository->findById($id, true);
            if ($question && $question->image_url) {
                Storage::disk(config('filesystems.default'))->delete($question->image_url);
            }
            $data['image_url'] = $this->handleFileUpload($data['image_file'], 'questions');
            unset($data['image_file']);
        } elseif (array_key_exists('image_file', $data) && !$data['image_file']) {
            // image_file key present but empty — clear the existing image
            $question = $question ?? $this->questionRepository->findById($id, true);
            if ($question && $question->image_url) {
                // Storage::disk(config('filesystems.default'))->delete($question->image_url);
            }
            $data['image_url'] = null;
            unset($data['image_file']);
        }
        
        if (isset($data['video_file']) && $data['video_file']) {
            // Delete old video if exists
            $question = $question ?? $this->questionRepository->findById($id, true);
            if ($question && $question->video_url) {
                // Storage::disk(config('filesystems.default'))->delete($question->video_url);
            }
            $data['video_url'] = $this->handleFileUpload($data['video_file'], 'questions');
            unset($data['video_file']);
        } elseif (array_key_exists('video_file', $data) && !$data['video_file']) {
            // video_file key present but empty — clear the existing video
            $question = $question ?? $this->questionRepository->findById($id, true);
            if ($question && $question->video_url) {
                // Storage::disk(config('filesystems.default'))->delete($question->video_url);
            }
            $data['video_url'] = null;
            unset($data['video_file']);
        }

        // Handle answers updates if provided
        $answers = $data['answers'] ?? null;
        unset($data['answers']);
        
        $currentLocale = app()->getLocale();

        // Fetch the question to determine translatable fields
        $q = $this->questionRepository->findById($id, true);
        if (!$q) {
            \Log::error('QuestionService: Question not found for update', ['question_id' => $id]);
            return false;
        }
        $translatableFields = $q->translatableFields();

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

        \Log::info('QuestionService Sending to Repository', [
            'question_id' => $id,
            'question_data' => $nonTranslatableData,
            'translatable_data' => $translatableData,
            'has_answers' => !empty($answers)
        ]);

        // Update non-translatable fields on the main table
        $result = false;
        if (!empty($nonTranslatableData)) {
            $result = $this->questionRepository->update($id, $nonTranslatableData);
        } else {
            // If no non-translatable data, still consider it a success
            $result = true;
        }

        // For default locale: also update translatable fields on the main table
        if (\App\Traits\Translatable::isDefaultLocale($currentLocale) && !empty($translatableData)) {
            $this->questionRepository->update($id, $translatableData);
        }

        // Always persist translation records for the current locale
        foreach ($translatableData as $field => $value) {
            if (!empty($value)) {
                $q->setTranslation($field, $currentLocale, $value);
            }
        }

        \Log::info('QuestionService Repository Update Result', [
            'question_id' => $id,
            'result' => $result
        ]);

        // Handle answers if provided
        if ($result && $answers && is_array($answers)) {
            // Check if any answer has null ID - if so, truncate all existing answers and recreate
            $hasNullId = false;
            foreach ($answers as $answerData) {
                if (!isset($answerData['id']) || $answerData['id'] === null) {
                    $hasNullId = true;
                    break;
                }
            }

            if ($hasNullId) {
                // Truncate all existing answers for this question
                \Log::info('QuestionService Truncating Answers', [
                    'question_id' => $id,
                    'reason' => 'Null ID detected in answers array'
                ]);
                
                // Force delete soft-deleted records to avoid duplicate key constraints
                // when recreating answers with the same ID
                Answer::where('question_id', $id)->forceDelete();
                
                // Recreate all answers
                foreach ($answers as $answerData) {
                    if (isset($answerData['id']) && $answerData['id'] !== null) {
                        // Recreate with specified ID
                        $this->recreateAnswerWithId($id, $answerData['id'], $answerData);
                    } else {
                        // Create new answer with generated ID
                        $this->createNewAnswer($id, $answerData);
                    }
                }
            } else {
                // No null IDs - just update existing answers
                foreach ($answers as $answerData) {
                    if (isset($answerData['id'])) {
                        $this->updateAnswer($id, $answerData['id'], $answerData);
                    }
                }
            }
        }

        return $result;
    }

    /**
     * Update a specific answer.
     *
     * @param string $questionId
     * @param string $answerId
     * @param array $data
     * @return bool
     */
    private function updateAnswer(string $questionId, string $answerId, array $data): bool
    {
        \Log::info('QuestionService Update Answer Called', [
            'question_id' => $questionId,
            'answer_id' => $answerId,
            'data' => array_diff_key($data, array_flip(['image_file', 'video_file']))
        ]);
        
        $answer = Answer::where('id', $answerId)
            ->where('question_id', $questionId)
            ->first();

        if (!$answer) {
            \Log::error('QuestionService Answer Not Found', [
                'question_id' => $questionId,
                'answer_id' => $answerId
            ]);
            return false;
        }
        
        \Log::info('QuestionService Answer Before Update', [
            'answer_id' => $answerId,
            'current_data' => $answer->toArray()
        ]);

        // Handle file uploads for answer
        $currentAnswerText = json_decode($answer->answer_text, true) ?? [];
        
        $imageUrl = $currentAnswerText['image_url'] ?? null;
        $videoUrl = $currentAnswerText['video_url'] ?? null;
        
        if (isset($data['image_file']) && $data['image_file']) {
            // Delete old image if exists
            if ($imageUrl) {
                Storage::disk(config('filesystems.default'))->delete($imageUrl);
            }
            $imageUrl = $this->handleFileUpload($data['image_file'], 'answers');
        }
        
        if (isset($data['video_file']) && $data['video_file']) {
            // Delete old video if exists
            if ($videoUrl) {
                Storage::disk(config('filesystems.default'))->delete($videoUrl);
            }
            $videoUrl = $this->handleFileUpload($data['video_file'], 'answers');
        }

        // Use plain string value with current locale awareness
        $currentLocale = app()->getLocale();
        $textValue = $data['text'] ?? '';
        $textFallback = $textValue !== '' ? $textValue : ($currentAnswerText['text'] ?? '');

        // Build answer_text JSON structure
        $answerTextJson = json_encode([
            'text' => $textFallback,
            'image_url' => $imageUrl,
            'video_url' => $videoUrl,
            'x' => $data['x'] ?? $currentAnswerText['x'] ?? null,
            'y' => $data['y'] ?? $currentAnswerText['y'] ?? null,
            'drop_zone' => $data['drop_zone'] ?? $currentAnswerText['drop_zone'] ?? null,
            'is_dragable' => $data['is_dragable'] ?? $currentAnswerText['is_dragable'] ?? null,
        ]);

        // Separate translatable fields from non-translatable answer data
        $translatableData = [];
        if ($textValue !== '') {
            $translatableData['answer_text'] = $answerTextJson;
        }
        $nonTranslatableData = $data;
        unset($nonTranslatableData['text'], $nonTranslatableData['image_file'], $nonTranslatableData['video_file'], $nonTranslatableData['x'], $nonTranslatableData['y'], $nonTranslatableData['drop_zone'], $nonTranslatableData['is_dragable'], $nonTranslatableData['id']);

        // Update non-translatable fields on the main table
        if (!empty($nonTranslatableData)) {
            $answer->update($nonTranslatableData);
        }

        // For default locale: also update answer_text on the main table
        if (\App\Traits\Translatable::isDefaultLocale($currentLocale) && !empty($translatableData)) {
            $answer->update($translatableData);
        }

        // Always persist translation record for the current locale
        if ($textValue !== '') {
            $mainDecoded = json_decode($answerTextJson, true);
            $answer->setTranslation('answer_text', $currentLocale, json_encode(array_merge($mainDecoded, ['text' => $textValue])));
        }

        $fresh = $answer->fresh();
        
        \Log::info('QuestionService Answer After Update', [
            'answer_id' => $answerId,
            'result' => (bool) $fresh,
            'updated_data' => $fresh?->toArray()
        ]);
        
        return (bool) $fresh;
    }

    /**
     * Create a new answer for a question.
     *
     * @param string $questionId
     * @param array $data
     * @return bool
     */
    private function createNewAnswer(string $questionId, array $data): bool
    {
        \Log::info('QuestionService Create Answer Called', [
            'question_id' => $questionId,
            'data' => array_diff_key($data, array_flip(['image_file', 'video_file']))
        ]);
        
        $question = $this->questionRepository->findById($questionId, true);
        
        if (!$question) {
            \Log::error('QuestionService Question Not Found', [
                'question_id' => $questionId
            ]);
            return false;
        }

        // Handle file uploads for answer
        $imageUrl = null;
        $videoUrl = null;
        
        if (isset($data['image_file']) && $data['image_file']) {
            $imageUrl = $this->handleFileUpload($data['image_file'], 'answers');
        }
        
        if (isset($data['video_file']) && $data['video_file']) {
            $videoUrl = $this->handleFileUpload($data['video_file'], 'answers');
        }

        // Use plain string value with current locale awareness
        $currentLocale = app()->getLocale();
        $textValue = $data['text'] ?? '';

        // Build answer_text JSON structure
        $answerText = json_encode([
            'text' => $textValue,
            'image_url' => $imageUrl,
            'video_url' => $videoUrl,
            'x' => $data['x'] ?? null,
            'y' => $data['y'] ?? null,
            'drop_zone' => $data['drop_zone'] ?? null,
            'is_dragable' => $data['is_dragable'] ?? null,
        ]);
        
        $answerId = (string) Str::uuid();
        
        $answer = Answer::create([
            'id' => $answerId,
            'question_id' => $questionId,
            'answer_text' => $answerText,
            'sequence' => $data['sequence'] ?? 1,
            'is_correct' => $data['is_correct'] ?? false,
        ]);

        // Always persist a translation record for the current locale
        if ($textValue !== '') {
            $mainDecoded = json_decode($answerText, true);
            $answer->setTranslation('answer_text', $currentLocale, json_encode(array_merge($mainDecoded, ['text' => $textValue])));
        }
        
        \Log::info('QuestionService Answer Created', [
            'answer_id' => $answerId,
            'question_id' => $questionId,
            'created_data' => $answer->toArray()
        ]);
        
        return true;
    }

    /**
     * Recreate an answer with a specific ID.
     *
     * @param string $questionId
     * @param string $answerId
     * @param array $data
     * @return bool
     */
    private function recreateAnswerWithId(string $questionId, string $answerId, array $data): bool
    {
        \Log::info('QuestionService Recreate Answer Called', [
            'question_id' => $questionId,
            'answer_id' => $answerId,
            'data' => array_diff_key($data, array_flip(['image_file', 'video_file']))
        ]);
        
        $question = $this->questionRepository->findById($questionId, true);
        
        if (!$question) {
            \Log::error('QuestionService Question Not Found', [
                'question_id' => $questionId
            ]);
            return false;
        }

        // Handle file uploads for answer
        $imageUrl = null;
        $videoUrl = null;
        
        if (isset($data['image_file']) && $data['image_file']) {
            $imageUrl = $this->handleFileUpload($data['image_file'], 'answers');
        }
        
        if (isset($data['video_file']) && $data['video_file']) {
            $videoUrl = $this->handleFileUpload($data['video_file'], 'answers');
        }

        // Use plain string value with current locale awareness
        $currentLocale = app()->getLocale();
        $textValue = $data['text'] ?? '';

        // Build answer_text JSON structure
        $answerText = json_encode([
            'text' => $textValue,
            'image_url' => $imageUrl,
            'video_url' => $videoUrl,
            'x' => $data['x'] ?? null,
            'y' => $data['y'] ?? null,
            'drop_zone' => $data['drop_zone'] ?? null,
            'is_dragable' => $data['is_dragable'] ?? null,
        ]);
        
        $answer = Answer::create([
            'id' => $answerId,
            'question_id' => $questionId,
            'answer_text' => $answerText,
            'sequence' => $data['sequence'] ?? 1,
            'is_correct' => $data['is_correct'] ?? false,
        ]);

        // Always persist a translation record for the current locale
        if ($textValue !== '') {
            $mainDecoded = json_decode($answerText, true);
            $answer->setTranslation('answer_text', $currentLocale, json_encode(array_merge($mainDecoded, ['text' => $textValue])));
        }
        
        \Log::info('QuestionService Answer Recreated', [
            'answer_id' => $answerId,
            'question_id' => $questionId,
            'created_data' => $answer->toArray()
        ]);
        
        return true;
    }

    /**
     * Resolve a text input for the current locale.
     *
     * Accepts a plain string value and returns it with the current locale info.
     * No longer accepts locale-keyed arrays — use separate fields per locale instead.
     *
     * @param mixed $input
     * @return array{value: string, locale: string, is_fallback: bool}
     */
    private function resolveLocaleInput(mixed $input): array
    {
        $currentLocale = app()->getLocale();
        $fallbackLocale = config('app.fallback_locale', 'en');

        return [
            'value' => (string) ($input ?? ''),
            'locale' => $currentLocale,
            'is_fallback' => $currentLocale === $fallbackLocale,
        ];
    }

    /**
     * Handle file upload to storage (local or S3).
     * Automatically uses the default disk configured in config/filesystems.php.
     *
     * @param \Illuminate\Http\UploadedFile $file
     * @param string $directory
     * @return string The public URL of the uploaded file
     */
    private function handleFileUpload($file, string $directory): string
    {
        // Get the default disk (local, public, or s3)
        $disk = config('filesystems.default');

        // Determine subdirectory based on file type
        $extension = strtolower($file->getClientOriginalExtension());
        
        // Check if it's a video or image
        $subdir = in_array($extension, ['mp4', 'avi', 'mov', 'wmv', 'flv']) ? 'videos' : 'images';
        
        // Generate unique filename
        $filename = time() . '_' . uniqid() . '.' . $extension;
        $path = $directory . '/' . $subdir . '/' . $filename;

        // Store file with public visibility
        Storage::disk($disk)->put($path, file_get_contents($file), 'public');

        // Return the public URL based on disk type
        if ($disk === 's3') {
            $bucket = config('filesystems.disks.s3.bucket');
            $region = config('filesystems.disks.s3.region');
            $baseUrl = config('filesystems.disks.s3.url');
            
            if ($baseUrl) {
                return rtrim($baseUrl, '/') . '/' . ltrim($path, '/');
            }
            return sprintf('https://%s.s3.%s.amazonaws.com/%s', $bucket, $region, $path);
        }
        
        // For local/public disk
        return config('app.url') . '/storage/' . $path;
    }

    /**
     * Delete a question.
     *
     * @param string $id
     * @return bool
     */
    public function delete(string $id): bool
    {
        return $this->questionRepository->delete($id);
    }
}

