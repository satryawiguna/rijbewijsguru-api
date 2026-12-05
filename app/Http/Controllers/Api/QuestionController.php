<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreQuestionRequest;
use App\Http\Requests\UpdateAnswerRequest;
use App\Http\Requests\UpdateQuestionRequest;
use App\Http\Resources\AnswerResource;
use App\Http\Resources\QuestionResource;
use App\Models\Answer;
use App\Services\Contracts\IQuestionService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;

class QuestionController extends Controller
{
    protected IQuestionService $questionService;

    public function __construct(IQuestionService $questionService)
    {
        $this->questionService = $questionService;
    }

    /**
     * List Questions
     *
     * @group Questions
     *
     * Get a list of questions with optional filtering, searching, sorting and pagination capabilities.
     * When page and limit parameters are not provided, returns all results without pagination.
     *
     * @queryParam page integer optional The page number for pagination. When omitted, pagination is disabled. Example: 1
     * @queryParam limit integer optional Number of items per page (max 100). When omitted, pagination is disabled. Example: 15
     * @queryParam exam_id integer optional Filter questions by exam ID. Example: 1
     * @queryParam category_id integer optional Filter questions by category ID. Example: 1
     * @queryParam type string optional Filter questions by type (MULTIPLE_OPTION, MULTIPLE_SELECT, DRAG_AND_DROP, INPUT). Example: MULTIPLE_OPTION
     * @queryParam source_type string optional Filter questions by source type. Example: BUILT_IN
     * @queryParam keyword string optional Search keyword to filter questions. Example: speed
     * @queryParam sortField string optional Field to sort by. Example: sequence
     * @queryParam sortOrder string optional Sort order: asc or desc. Example: asc
     *
     * @param Request $request
     */
    public function index(Request $request): JsonResponse
    {
        // Validate request parameters
        $request->validate([
            'page' => 'integer|min:1',
            'limit' => 'integer|min:1|max:100',
            'exam_id' => 'integer|exists:exams,id',
            'category_id' => 'integer|exists:categories,id',
            'type' => 'string|in:MULTIPLE_OPTION,MULTIPLE_SELECT,DRAG_AND_DROP,INPUT',
            'source_type' => 'string',
            'keyword' => 'string|max:255',
            'sortField' => 'string|in:sequence,created_at,updated_at,type',
            'sortOrder' => 'string|in:asc,desc'
        ]);

        // Extract parameters
        $page = $request->input('page');
        $limit = $request->input('limit');
        $keyword = $request->input('keyword');
        $sortField = $request->input('sortField');
        $sortOrder = $request->input('sortOrder', 'asc');

        // Build filters array
        $filters = [];
        if ($request->has('exam_id')) {
            $filters['exam_id'] = $request->input('exam_id');
        }
        if ($request->has('category_id')) {
            $filters['category_id'] = $request->input('category_id');
        }
        if ($request->has('type')) {
            $filters['type'] = $request->input('type');
        }
        if ($request->has('source_type')) {
            $filters['source_type'] = $request->input('source_type');
        }

        // Determine if pagination is requested
        $isPaginated = $page !== null && $limit !== null;

        $questions = $this->questionService->listQuestions($filters, $limit, $page, $keyword, $sortField, $sortOrder);

        // Return different response format based on pagination mode
        if ($isPaginated) {
            return response()->json([
                'type' => 'SUCCESS',
                'code_status' => 200,
                'result' => QuestionResource::collection($questions->items()),
                'pagination' => [
                    'page' => $questions->currentPage(),
                    'limit' => $questions->perPage(),
                    'total' => $questions->total(),
                    'totalPages' => $questions->lastPage(),
                    'hasMore' => $questions->hasMorePages()
                ]
            ]);
        } else {
            return response()->json([
                'type' => 'SUCCESS',
                'code_status' => 200,
                'result' => QuestionResource::collection($questions)
            ]);
        }
    }

    /**
     * Show Question
     *
     * @group Questions
     *
     * Get details of a specific question by ID including its answers.
     *
     * @urlParam id string required The UUID of the question. Example: 9d5e8b7a-1234-5678-90ab-cdef12345678
     *
     * @param string $id
     */
    public function show(string $id): JsonResponse
    {
        $question = $this->questionService->findById($id);

        if (!$question) {
            return response()->json([
                'type' => 'ERROR',
                'code_status' => 404,
                'message' => 'Question not found'
            ], 404);
        }

        return response()->json([
            'type' => 'SUCCESS',
            'code_status' => 200,
            'result' => new QuestionResource($question)
        ]);
    }

    /**
     * Create Question with Answers
     *
     * @group Questions
     *
     * Create a new question with its answers. All fields are available for all types, but required fields vary by question type.
     *
     * **MULTIPLE_OPTION:** Min 2 answers, exactly 1 correct, requires `text` (can include image/video)
     * **MULTIPLE_SELECT:** Min 2 answers, min 1 correct, requires `text` (can include image/video)
     * **DRAG_AND_DROP:** Min 1 answer, min 1 correct, requires `is_dragable` (can include text/image/video/coordinates)
     * **INPUT:** Exactly 1 answer that must be correct, requires `text` (can include image/video)
     *
     * @bodyParam exam_id integer required The exam ID. Example: 1
     * @bodyParam category_id integer required The category ID. Example: 2
     * @bodyParam question_text string required The question text. Example: What is the speed limit in urban areas?
     * @bodyParam type string required Question type. Example: MULTIPLE_OPTION
     * @bodyParam sequence integer Display order. If not provided, will be last sequence + 1. Example: 1
     * @bodyParam explanation string Explanation text. Example: The standard speed limit is 50 km/h.
     * @bodyParam source_type string Source type. Example: BUILT_IN
     * @bodyParam source_id string Source identifier.
     * @bodyParam image_file file Question image file (max 5MB). Example: image.jpg
     * @bodyParam video_file file Question video file (max 50MB). Example: video.mp4
     * @bodyParam answers object[] required Array of answers.
     * @bodyParam answers[].text string Answer text for all question types. Example: 50 km/h
     * @bodyParam answers[].image_file file Answer image file (max 5MB). Example: answer.jpg
     * @bodyParam answers[].video_file file Answer video file (max 50MB). Example: answer.mp4
     * @bodyParam answers[].sequence integer Answer order. Example: 1
     * @bodyParam answers[].is_correct boolean required Is this answer correct. Example: true
     * @bodyParam answers[].x string X coordinate for DRAG_AND_DROP type. Example: 10
     * @bodyParam answers[].y string Y coordinate for DRAG_AND_DROP type. Example: 20
     * @bodyParam answers[].drop_zone string Drop zone for DRAG_AND_DROP type. Example: zone_1
     * @bodyParam answers[].is_dragable boolean Is draggable for DRAG_AND_DROP type (can also include image/video). Example: true
     *
     * @param StoreQuestionRequest $request
     */
    public function store(StoreQuestionRequest $request): JsonResponse
    {
        try {
            $validated = $request->validated();

            // Type-specific business logic validation
            $questionType = $validated['type'];
            $this->validateAnswerCorrectness($validated['answers'], $questionType);

            // Create question with answers
            $question = $this->questionService->createWithAnswers($validated);

            return response()->json([
                'type' => 'SUCCESS',
                'code_status' => 201,
                'message' => 'Question created successfully',
                'result' => new QuestionResource($question)
            ], 201);

        } catch (ValidationException $e) {
            return response()->json([
                'type' => 'ERROR',
                'code_status' => 422,
                'message' => 'Validation failed',
                'errors' => $e->errors()
            ], 422);
        } catch (\Exception $e) {
            return response()->json([
                'type' => 'ERROR',
                'code_status' => 500,
                'message' => 'Failed to create question: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Validate answer correctness based on question type.
     *
     * @param array $answers
     * @param string $questionType
     * @throws ValidationException
     */
    private function validateAnswerCorrectness(array $answers, string $questionType): void
    {
        $answersCount = count($answers);
        $correctAnswersCount = collect($answers)->where('is_correct', true)->count();

        switch ($questionType) {
            case 'MULTIPLE_OPTION':
                // Must have at least 2 options and exactly 1 correct answer
                if ($answersCount < 2) {
                    throw ValidationException::withMessages([
                        'answers' => ['MULTIPLE_OPTION questions must have at least 2 answer options.']
                    ]);
                }
                if ($correctAnswersCount !== 1) {
                    throw ValidationException::withMessages([
                        'answers' => ['MULTIPLE_OPTION questions must have exactly 1 correct answer.']
                    ]);
                }
                // Validate required fields
                foreach ($answers as $index => $answer) {
                    if (empty($answer['text'])) {
                        throw ValidationException::withMessages([
                            "answers.{$index}.text" => ['The text field is required for MULTIPLE_OPTION questions.']
                        ]);
                    }
                }
                break;

            case 'MULTIPLE_SELECT':
                // Must have at least 2 options and at least 1 correct answer
                if ($answersCount < 2) {
                    throw ValidationException::withMessages([
                        'answers' => ['MULTIPLE_SELECT questions must have at least 2 answer options.']
                    ]);
                }
                if ($correctAnswersCount < 1) {
                    throw ValidationException::withMessages([
                        'answers' => ['MULTIPLE_SELECT questions must have at least 1 correct answer.']
                    ]);
                }
                // Validate required fields
                foreach ($answers as $index => $answer) {
                    if (empty($answer['text'])) {
                        throw ValidationException::withMessages([
                            "answers.{$index}.text" => ['The text field is required for MULTIPLE_SELECT questions.']
                        ]);
                    }
                }
                break;

            case 'INPUT':
                // Must have exactly 1 answer and it must be correct
                if ($answersCount !== 1) {
                    throw ValidationException::withMessages([
                        'answers' => ['INPUT questions must have exactly 1 answer.']
                    ]);
                }
                if ($correctAnswersCount !== 1) {
                    throw ValidationException::withMessages([
                        'answers' => ['INPUT questions must have the answer marked as correct.']
                    ]);
                }
                // Validate required fields
                if (empty($answers[0]['text'])) {
                    throw ValidationException::withMessages([
                        'answers.0.text' => ['The text field is required for INPUT questions.']
                    ]);
                }
                break;

            case 'DRAG_AND_DROP':
                // Must have at least 1 correct answer
                if ($correctAnswersCount < 1) {
                    throw ValidationException::withMessages([
                        'answers' => ['DRAG_AND_DROP questions must have at least 1 correct answer.']
                    ]);
                }
                // Validate required fields for drag and drop
                foreach ($answers as $index => $answer) {
                    if (!isset($answer['is_dragable'])) {
                        throw ValidationException::withMessages([
                            "answers.{$index}.is_dragable" => ['The is_dragable field is required for DRAG_AND_DROP questions.']
                        ]);
                    }
                }
                break;
        }
    }

    /**
     * Update Question
     *
     * @group Questions
     *
     * Update an existing question and optionally its answers.
     * 
     * Note: Use POST method when uploading files with multipart/form-data. 
     * PUT method is also supported but may have issues with multipart data.
     * 
     * Important: If any answer in the answers array has a null ID, ALL existing answers 
     * for this question will be deleted and recreated from the provided array. 
     * Answers with specified IDs will be recreated with those IDs. 
     * Answers with null IDs will be created with new generated IDs.
     * 
     * If all answers have non-null IDs, only those specific answers will be updated 
     * without affecting other answers.
     *
     * @urlParam id string required The UUID of the question. Example: 9d5e8b7a-1234-5678-90ab-cdef12345678
     * @bodyParam exam_id integer The exam ID. Example: 28
     * @bodyParam category_id integer The category ID. Example: 8
     * @bodyParam type string Question type. Example: DRAG_AND_DROP
     * @bodyParam source_type string Source type. Example: BUILT_IN
     * @bodyParam question_text string The question text. Example: Updated question text
     * @bodyParam explanation string Explanation text. Example: Updated explanation
     * @bodyParam image_file file Question image file (max 5MB). Example: image.jpg
     * @bodyParam video_file file Question video file (max 50MB). Example: video.mp4
     * @bodyParam sequence integer Display order. Example: 5
     * @bodyParam answers array Optional array of answers. If any ID is null, all answers will be truncated and recreated. Example: [{"id": "answer-uuid", "text": "Keep this ID"}, {"id": null, "text": "New answer"}]
     * @bodyParam answers[].id string The UUID of the answer. Set to null to trigger full recreation. When recreating, non-null IDs will be preserved. Example: 8c4d7a6b-5432-1098-76fe-dcba09876543
     * @bodyParam answers[].text string Answer text. Example: Updated answer
     * @bodyParam answers[].image_file file Answer image file (max 5MB). Example: answer.jpg
     * @bodyParam answers[].video_file file Answer video file (max 50MB). Example: answer.mp4
     * @bodyParam answers[].sequence integer Answer order. Example: 2
     * @bodyParam answers[].is_correct boolean Is this answer correct. Example: true
     * @bodyParam answers[].x string X coordinate for DRAG_AND_DROP type. Example: 15
     * @bodyParam answers[].y string Y coordinate for DRAG_AND_DROP type. Example: 25
     * @bodyParam answers[].drop_zone string Drop zone for DRAG_AND_DROP type. Example: updated_zone
     * @bodyParam answers[].is_dragable boolean Is draggable for DRAG_AND_DROP type. Example: true
     *
     * @param UpdateQuestionRequest $request
     * @param string $id
     */
    public function update(UpdateQuestionRequest $request, string $id): JsonResponse
    {
        $question = $this->questionService->findById($id);

        if (!$question) {
            return response()->json([
                'type' => 'ERROR',
                'code_status' => 404,
                'message' => 'Question not found'
            ], 404);
        }

        try {
            Log::info('Question Update Raw Request', [
                'question_id' => $id,
                'all_input' => $request->all(),
                'has_files' => $request->hasFile('image_file') || $request->hasFile('video_file'),
                'content_type' => $request->header('Content-Type')
            ]);
            
            $validated = $request->validated();
            
            Log::info('Question Update Request', [
                'question_id' => $id,
                'received_data' => $validated
            ]);

            // If answers array contains any null ID, all answers will be truncated and recreated
            // No need to validate existing IDs since they will be recreated
            if (isset($validated['answers']) && is_array($validated['answers'])) {
                $hasNullId = false;
                foreach ($validated['answers'] as $answerData) {
                    if (!isset($answerData['id']) || $answerData['id'] === null) {
                        $hasNullId = true;
                        break;
                    }
                }
                
                // Only validate existing answer IDs if we're NOT doing a full recreation
                if (!$hasNullId) {
                    foreach ($validated['answers'] as $answerData) {
                        if (isset($answerData['id']) && $answerData['id'] !== null) {
                            $answer = Answer::where('id', $answerData['id'])
                                ->where('question_id', $id)
                                ->first();
                            
                            if (!$answer) {
                                return response()->json([
                                    'type' => 'ERROR',
                                    'code_status' => 404,
                                    'message' => "Answer with ID {$answerData['id']} not found for this question"
                                ], 404);
                            }
                        }
                    }
                }
            }

            $updateResult = $this->questionService->update($id, $validated);

            Log::info('Question Update Result', [
                'question_id' => $id,
                'update_success' => $updateResult
            ]);

            if (!$updateResult) {
                Log::error('Question Update Failed', ['question_id' => $id]);
                return response()->json([
                    'type' => 'ERROR',
                    'code_status' => 500,
                    'message' => 'Failed to update question'
                ], 500);
            }

            $updatedQuestion = $this->questionService->findById($id);
            
            Log::info('Question Updated Successfully', [
                'question_id' => $id,
                'updated_data' => $updatedQuestion->toArray()
            ]);

            return response()->json([
                'type' => 'SUCCESS',
                'code_status' => 200,
                'message' => 'Question updated successfully',
                'result' => new QuestionResource($updatedQuestion)
            ]);

        } catch (ValidationException $e) {
            return response()->json([
                'type' => 'ERROR',
                'code_status' => 422,
                'message' => 'Validation failed',
                'errors' => $e->errors()
            ], 422);
        }
    }

    /**
     * Delete Question
     *
     * @group Questions
     *
     * Delete a question by ID.
     *
     * @urlParam id string required The UUID of the question. Example: 9d5e8b7a-1234-5678-90ab-cdef12345678
     *
     * @param string $id
     */
    public function destroy(string $id): JsonResponse
    {
        $question = $this->questionService->findById($id);

        if (!$question) {
            return response()->json([
                'type' => 'ERROR',
                'code_status' => 404,
                'message' => 'Question not found'
            ], 404);
        }

        $this->questionService->delete($id);

        return response()->json([
            'type' => 'SUCCESS',
            'code_status' => 200,
            'message' => 'Question deleted successfully'
        ]);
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
     * Update Answer
     *
     * @group Questions
     *
     * Update an existing answer for a question.
     * 
     * Note: Use POST method when uploading files with multipart/form-data.
     * PUT method is also supported but may have issues with multipart data.
     *
     * @urlParam questionId string required The UUID of the question. Example: 9d5e8b7a-1234-5678-90ab-cdef12345678
     * @urlParam answerId string required The UUID of the answer. Example: 8c4d7a6b-5432-1098-76fe-dcba09876543
     * @bodyParam text string Answer text for all question types. Example: Updated answer
     * @bodyParam image_file file Answer image file for all types (max 5MB). Example: answer.jpg
     * @bodyParam video_file file Answer video file for all types (max 50MB). Example: answer.mp4
     * @bodyParam sequence integer Answer order. Example: 2
     * @bodyParam is_correct boolean Is this answer correct. Example: false
     * @bodyParam x string X coordinate for DRAG_AND_DROP type. Example: 15
     * @bodyParam y string Y coordinate for DRAG_AND_DROP type. Example: 25
     * @bodyParam drop_zone string Drop zone for DRAG_AND_DROP type. Example: updated_zone
     * @bodyParam is_dragable boolean Is draggable for DRAG_AND_DROP type. Example: false
     *
     * @param UpdateAnswerRequest $request
     * @param string $questionId
     * @param string $answerId
     */
    public function updateAnswer(UpdateAnswerRequest $request, string $questionId, string $answerId): JsonResponse
    {
        // Check if question exists
        $question = $this->questionService->findById($questionId);
        
        if (!$question) {
            return response()->json([
                'type' => 'ERROR',
                'code_status' => 404,
                'message' => 'Question not found'
            ], 404);
        }

        // Find answer and verify it belongs to the question
        $answer = Answer::where('id', $answerId)
            ->where('question_id', $questionId)
            ->first();

        if (!$answer) {
            return response()->json([
                'type' => 'ERROR',
                'code_status' => 404,
                'message' => 'Answer not found for this question'
            ], 404);
        }

        try {
            $validated = $request->validated();

            // Handle file uploads for answer
            $currentAnswerText = json_decode($answer->answer_text, true) ?? [];
            
            $imageUrl = $currentAnswerText['image_url'] ?? null;
            $videoUrl = $currentAnswerText['video_url'] ?? null;
            
            if ($request->hasFile('image_file')) {
                // Delete old image if exists
                if ($imageUrl) {
                    Storage::disk(config('filesystems.default'))->delete($imageUrl);
                }
                $imageUrl = $this->handleFileUpload($request->file('image_file'), 'answers');
            }
            
            if ($request->hasFile('video_file')) {
                // Delete old video if exists
                if ($videoUrl) {
                    Storage::disk(config('filesystems.default'))->delete($videoUrl);
                }
                $videoUrl = $this->handleFileUpload($request->file('video_file'), 'answers');
            }

            // Resolve multilingual text (accepts plain string or locale map)
            $textInput    = $validated['text'] ?? null;
            $fallbackLocale = config('app.fallback_locale', 'en');
            if (is_array($textInput)) {
                $textFallback       = $textInput[$fallbackLocale] ?? (count($textInput) ? reset($textInput) : '');
                $textTranslations   = array_filter($textInput, fn($k) => $k !== $fallbackLocale, ARRAY_FILTER_USE_KEY);
            } else {
                $textFallback       = (string) ($textInput ?? '');
                $textTranslations   = [];
            }
            $textFallback = $textFallback !== '' ? $textFallback : ($currentAnswerText['text'] ?? '');

            // All question types use the same JSON structure for answer_text
            $validated['answer_text'] = json_encode([
                'text' => $textFallback,
                'image_url' => $imageUrl,
                'video_url' => $videoUrl,
                'x' => $validated['x'] ?? $currentAnswerText['x'] ?? null,
                'y' => $validated['y'] ?? $currentAnswerText['y'] ?? null,
                'drop_zone' => $validated['drop_zone'] ?? $currentAnswerText['drop_zone'] ?? null,
                'is_dragable' => $validated['is_dragable'] ?? $currentAnswerText['is_dragable'] ?? null,
            ]);
            
            // Remove individual fields after encoding
            unset($validated['text'], $validated['image_file'], $validated['video_file'], $validated['x'], $validated['y'], $validated['drop_zone'], $validated['is_dragable']);

            $answer->update($validated);

            // Persist non-fallback locale translations for answer_text
            if (!empty($textTranslations)) {
                $mainDecoded = json_decode($validated['answer_text'], true);
                foreach ($textTranslations as $locale => $nlText) {
                    if ($nlText !== null && $nlText !== '') {
                        $answer->setTranslation('answer_text', $locale, json_encode(array_merge($mainDecoded, ['text' => $nlText])));
                    }
                }
            }

            return response()->json([
                'type' => 'SUCCESS',
                'code_status' => 200,
                'message' => 'Answer updated successfully',
                'result' => new AnswerResource($answer->fresh())
            ]);

        } catch (ValidationException $e) {
            return response()->json([
                'type' => 'ERROR',
                'code_status' => 422,
                'message' => 'Validation failed',
                'errors' => $e->errors()
            ], 422);
        }
    }
}
