<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\ExamResource;
use App\Http\Resources\StudentExamResource;
use App\Http\Resources\StartExamResource;
use App\Http\Resources\SubmitExamResource;
use App\Http\Resources\SubmitAnswerResource;
use App\Http\Resources\StudentAnswerResource;
use App\Services\Contracts\IExamService;
use App\Services\Contracts\IStudentExamService;
use App\Services\Contracts\IBadgeService;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use Illuminate\Validation\ValidationException;

class ExamController extends Controller
{
    protected IExamService $examService;
    protected IStudentExamService $studentExamService;
    protected IBadgeService $badgeService;

    public function __construct(
        IExamService $examService,
        IStudentExamService $studentExamService,
        IBadgeService $badgeService
    ) {
        $this->examService = $examService;
        $this->studentExamService = $studentExamService;
        $this->badgeService = $badgeService;
    }

    /**
     * List Exams.
     *
     * @group Exams
     *
     * Get a list of exams with optional filtering, searching, sorting and pagination capabilities.
     * When page and limit parameters are not provided, returns all results without pagination.
     *
     * @queryParam page integer optional The page number for pagination. When omitted, pagination is disabled. Example: 1
     * @queryParam limit integer optional Number of items per page (max 100). When omitted, pagination is disabled. Example: 15
     * @queryParam category_id integer optional Filter exams by category ID. Example: 1
     * @queryParam keyword string optional Search keyword to filter exams by name or description. Example: driving
     * @queryParam sortField string optional Field to sort by (e.g., name, sequence, published, created_at). Example: sequence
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
            'category_id' => 'integer|exists:categories,id',
            'keyword' => 'string|max:255',
            'sortField' => 'string|in:id,name,sequence,passed_minimum_score,category_id,published,created_at,updated_at',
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
        if ($request->has('category_id')) {
            $filters['category_id'] = $request->input('category_id');
        }

        // Determine if pagination is requested
        $isPaginated = $page !== null && $limit !== null;

        $exams = $this->examService->listExams($filters, $limit, $page, $keyword, $sortField, $sortOrder);

        // Return different response format based on pagination mode
        if ($isPaginated) {
            return response()->json([
                'type' => 'SUCCESS',
                'code_status' => 200,
                'result' => ExamResource::collection($exams->items()),
                'pagination' => [
                    'page' => $exams->currentPage(),
                    'limit' => $exams->perPage(),
                    'total' => $exams->total(),
                    'totalPages' => $exams->lastPage(),
                    'hasMore' => $exams->hasMorePages()
                ]
            ]);
        } else {
            return response()->json([
                'type' => 'SUCCESS',
                'code_status' => 200,
                'result' => ExamResource::collection($exams)
            ]);
        }
    }

    /**
     * List Exams for Client.
     * @group Exams
     *
     * Get a list of published exams with optional filtering, searching, sorting and pagination capabilities.
     * When page and limit parameters are not provided, returns all results without pagination.
     * Only exams with published=true are returned.
     *
     * @queryParam page integer optional The page number for pagination. When omitted, pagination is disabled. Example: 1
     * @queryParam limit integer optional Number of items per page (max 100). When omitted, pagination is disabled. Example: 15
     * @queryParam category_id integer optional Filter exams by category ID. Example: 1
     * @queryParam keyword string optional Search keyword to filter exams by name or description. Example: driving
     * @queryParam sortField string optional Field to sort by (e.g., name, sequence, created_at). Example: sequence
     * @queryParam sortOrder string optional Sort order: asc or desc. Example: asc
     *
     * @param Request $request
     */
    public function indexClient(Request $request): JsonResponse
    {
        // Validate request parameters
        $request->validate([
            'page' => 'integer|min:1',
            'limit' => 'integer|min:1|max:100',
            'category_id' => 'integer|exists:categories,id',
            'keyword' => 'string|max:255',
            'sortField' => 'string|in:id,name,sequence,passed_minimum_score,category_id,created_at,updated_at',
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
        if ($request->has('category_id')) {
            $filters['category_id'] = $request->input('category_id');
        }

        // Determine if pagination is requested
        $isPaginated = $page !== null && $limit !== null;

        // Get published exams through service layer
        $exams = $this->examService->listPublishedExams($filters, $limit, $page, $keyword, $sortField, $sortOrder);

        // Return different response format based on pagination mode
        if ($isPaginated) {
            return response()->json([
                'type' => 'SUCCESS',
                'code_status' => 200,
                'result' => ExamResource::collection($exams->items()),
                'pagination' => [
                    'page' => $exams->currentPage(),
                    'limit' => $exams->perPage(),
                    'total' => $exams->total(),
                    'totalPages' => $exams->lastPage(),
                    'hasMore' => $exams->hasMorePages()
                ]
            ]);
        } else {
            return response()->json([
                'type' => 'SUCCESS',
                'code_status' => 200,
                'result' => ExamResource::collection($exams)
            ]);
        }
    }

    /**
     * Show Exam.
     *
     * @group Exams
     *
     * @urlParam id integer required The ID of the exam. Example: 1
     *
     * @param int $id
     */
    public function show(int $id): JsonResponse
    {
        $exam = $this->examService->findById($id);

        if (!$exam) {
            return response()->json([
                'type' => 'ERROR',
                'code_status' => 404,
                'message' => 'Exam not found'
            ], 404);
        }

        return response()->json([
            'type' => 'SUCCESS',
            'code_status' => 200,
            'result' => new ExamResource($exam)
        ]);
    }

    /**
     * Show Exams for Client.
     * @group Exams
     *
     * @urlParam id integer required The ID of the exam. Example: 1
     *
     * @param int $id
     */
    public function showClient(int $id): JsonResponse
    {
        $exam = $this->examService->findPublishedById($id);

        if (!$exam) {
            return response()->json([
                'type' => 'ERROR',
                'code_status' => 404,
                'message' => 'Exam not found'
            ], 404);
        }

        return response()->json([
            'type' => 'SUCCESS',
            'code_status' => 200,
            'result' => new ExamResource($exam)
        ]);
    }

    /**
     * Create Exam.
     *
     * @group Exams
     *
     * @bodyParam name string required The name of the exam. Example: Driving License Test
     * @bodyParam description string optional Description of the exam. Example: Standard driving license theory exam
     * @bodyParam image_url string optional URL to the exam image. Example: https://example.com/exam-image.jpg
     * @bodyParam sequence integer optional Display order sequence. Example: 1
     * @bodyParam passed_minimum_score integer optional Minimum score required to pass (0-100). Example: 80
     * @bodyParam category_id integer optional The category ID for the exam. Example: 1
     * @bodyParam published boolean optional Whether the exam is published (visible to students). Default: false. Example: true
     *
     * @param Request $request
     */
    public function store(Request $request): JsonResponse
    {
        try {
            $validatedData = $request->validate([
                'name' => 'required|string|max:255',
                'description' => 'nullable|string',
                'image_url' => 'nullable|string|url|max:500',
                'sequence' => 'nullable|integer|min:0',
                'passed_minimum_score' => 'nullable|integer|min:0|max:100',
                'limit_time_duration' => 'nullable|integer|min:0',
                'category_id' => 'nullable|integer|exists:categories,id',
                'published' => 'nullable|boolean'
            ]);

            $exam = $this->examService->create($validatedData);

            return response()->json([
                'type' => 'SUCCESS',
                'code_status' => 201,
                'message' => __('messages.exam.created'),
                'result' => new ExamResource($exam)
            ], 201);
        } catch (ValidationException $e) {
            return response()->json([
                'type' => 'ERROR',
                'code_status' => 422,
                'message' => __('messages.validation_failed'),
                'errors' => $e->errors()
            ], 422);
        }
    }

    /**
     * Update Exam.
     *
     * @group Exams
     *
     * @urlParam id integer required The ID of the exam to update. Example: 1
     * @bodyParam name string optional The name of the exam. Example: Driving License Test
     * @bodyParam description string optional Description of the exam. Example: Advanced driving license theory exam
     * @bodyParam image_url string optional URL to the exam image. Example: https://example.com/exam-image.jpg
     * @bodyParam sequence integer optional Display order sequence. Example: 2
     * @bodyParam passed_minimum_score integer optional Minimum score required to pass (0-100). Example: 85
     * @bodyParam limit_time_duration integer optional Time limit in seconds. Example: 1800
     * @bodyParam category_id integer optional The category ID for the exam. Example: 1
     * @bodyParam published boolean optional Whether the exam is published (visible to students). Example: true
     *
     * @param Request $request
     * @param int $id
     */
    public function update(Request $request, int $id): JsonResponse
    {
        try {
            $validatedData = $request->validate([
                'name' => 'sometimes|required|string|max:255',
                'description' => 'nullable|string',
                'image_url' => 'nullable|string|url|max:500',
                'sequence' => 'nullable|integer|min:0',
                'passed_minimum_score' => 'nullable|integer|min:0|max:100',
                'limit_time_duration' => 'nullable|integer|min:0',
                'category_id' => 'nullable|integer|exists:categories,id',
                'published' => 'nullable|boolean'
            ]);

        $exam = $this->examService->update($id, $validatedData);

            if (!$exam) {
                return response()->json([
                    'type'        => 'ERROR',
                    'code_status' => 404,
                    'message'     => 'Exam not found'
                ], 404);
            }

            return response()->json([
                'type' => 'SUCCESS',
                'code_status' => 200,
                'message' => __('messages.exam.updated'),
                'result' => new ExamResource($exam)
            ]);
        } catch (ValidationException $e) {
            return response()->json([
                'type' => 'ERROR',
                'code_status' => 422,
                'message' => __('messages.validation_failed'),
                'errors' => $e->errors()
            ], 422);
        }
    }

    /**
     * Delete Exam.
     *
     * @group Exams
     *
     * @urlParam id integer required The ID of the exam to delete. Example: 1
     *
     * @param int $id
     */
    public function destroy(int $id): JsonResponse
    {
        $deleted = $this->examService->delete($id);

        if (!$deleted) {
            return response()->json([
                'type' => 'ERROR',
                'code_status' => 404,
                'message' => 'Exam not found'
            ], 404);
        }

        return response()->json([
            'type' => 'SUCCESS',
            'code_status' => 200,
            'message' => __('messages.exam.deleted')
        ]);
    }

    /**
     * List Exams with It's Histories at Student.
     *
     * @group Exams
     *
     * Get a list of exams with the authenticated student's exam history.
     * Includes student_exam data showing whether the student has taken each exam.
     * 
     * Exams are filtered based on sequential progression:
     * - Student must complete all previous exams (by sequence) to see the next one
     * - Student can proceed even if they FAILED the previous exam
     * - Once an exam is started or completed, it will always be visible
     *
     * @queryParam page integer optional The page number for pagination. When omitted, pagination is disabled. Example: 1
     * @queryParam limit integer optional Number of items per page (max 100). When omitted, pagination is disabled. Example: 15
     * @queryParam category_id integer optional Filter exams by category ID. Example: 1
     * @queryParam has_student_exam boolean optional Filter by whether student has taken exam (true/false/1/0). Example: true
     * @queryParam keyword string optional Search keyword to filter exams by name or description. Example: driving
     * @queryParam sortField string optional Field to sort by (e.g., name, sequence, created_at). Example: sequence
     * @queryParam sortOrder string optional Sort order: asc or desc. Example: asc
     *
     * @param Request $request
     */
    public function indexStudent(Request $request): JsonResponse
    {
        // Validate request parameters
        $request->validate([
            'page' => 'integer|min:1',
            'limit' => 'integer|min:1|max:100',
            'category_id' => 'integer|exists:categories,id',
            'has_student_exam' => 'boolean',
            'keyword' => 'string|max:255',
            'sortField' => 'string|in:id,name,sequence,passed_minimum_score,category_id,created_at,updated_at',
            'sortOrder' => 'string|in:asc,desc'
        ]);

        // Get authenticated user
        $user = $request->user();

        // Extract parameters
        $page = $request->input('page');
        $limit = $request->input('limit');
        $keyword = $request->input('keyword');
        $sortField = $request->input('sortField');
        $sortOrder = $request->input('sortOrder', 'asc');

        // Build filters array
        $filters = [];
        if ($request->has('category_id')) {
            $filters['category_id'] = $request->input('category_id');
        }
        if ($request->has('has_student_exam')) {
            $filters['has_student_exam'] = $request->boolean('has_student_exam');
        }

        // Determine if pagination is requested
        $isPaginated = $page !== null && $limit !== null;

        $exams = $this->examService->listExamsForStudent(
            $user->id,
            $filters,
            $limit,
            $page,
            $keyword,
            $sortField,
            $sortOrder
        );

        // Return different response format based on pagination mode
        if ($isPaginated) {
            return response()->json([
                'type' => 'SUCCESS',
                'code_status' => 200,
                'result' => StudentExamResource::collection($exams->items()),
                'pagination' => [
                    'page' => $exams->currentPage(),
                    'limit' => $exams->perPage(),
                    'total' => $exams->total(),
                    'totalPages' => $exams->lastPage(),
                    'hasMore' => $exams->hasMorePages()
                ]
            ]);
        } else {
            return response()->json([
                'type' => 'SUCCESS',
                'code_status' => 200,
                'result' => StudentExamResource::collection($exams)
            ]);
        }
    }

    /**
     * Start Exam at Student.
     *
     * @group Exams
     *
     * Start a new exam for the authenticated student. This endpoint will:
     * - Validate that the student has an active subscription
     * - Verify the exam exists and has questions
     * - Check that all previous exams in sequence have been taken (globally, not just same category)
     * - Student can proceed even if they FAILED the previous exam
     * - Ensure no other ongoing exam exists for this exam
     * - Create a new StudentExam record with randomized questions
     *
     * The questions will be returned in a randomized order that persists for this exam attempt.
     * The exam timer starts immediately when this endpoint is called.
     *
     * Sequential exam requirement: To start an exam with sequence N, the student must have
     * completed (taken) all exams with sequence < N first (regardless of pass/fail status). 
     * For example, to take exam sequence 2, the student must have taken exam sequence 1 first,
     * even if they failed it.
     *
     * @urlParam id integer required The ID of the exam to start. Example: 1
     *
     * @param int $id
     * @param Request $request
     */
    public function startExam(int $id, Request $request): JsonResponse
    {
        try {
            $user = $request->user();

            // Start the exam - all validations happen in the service
            $studentExam = $this->studentExamService->startExam($user->id, $id);

            // Load necessary relationships for response
            $studentExam->load([
                'exam',
                'studentAnswers.question.answers',
                'studentAnswers.question.translations',
                'studentAnswers.question.answers.translations'
            ]);

            return response()->json([
                'type' => 'SUCCESS',
                'code_status' => 200,
                'message' => 'Exam started successfully',
                'result' => new StartExamResource($studentExam)
            ]);

        } catch (\InvalidArgumentException $e) {
            return response()->json([
                'type' => 'ERROR',
                'code_status' => 400,
                'message' => $e->getMessage()
            ], 400);

        } catch (\Exception $e) {
            return response()->json([
                'type' => 'ERROR',
                'code_status' => 500,
                'message' => 'An error occurred while starting the exam: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Submit a Single Answer at Student.
     *
     * @group Exams
     *
     * Submit a single answer for a specific question in an ongoing exam. This endpoint:
     * - Validates that the student exam exists and belongs to the authenticated user
     * - Verifies the exam is in ON_GOING status
     * - Validates that the question exists in the exam
     * - Stores the submitted answer WITHOUT evaluation (to prevent cheating)
     * - Answer correctness is ONLY evaluated when the full exam is submitted
     * - Updates the student_answer record with the submitted answer
     * - Returns confirmation without revealing if the answer is correct
     *
     * This endpoint allows students to submit answers one by one during the exam,
     * saving progress incrementally without exposing correct answers.
     *
     * @urlParam studentExamId string required The UUID of the student exam. Example: 550e8400-e29b-41d4-a716-446655440000
     * @urlParam questionId string required The UUID of the question to answer. Example: 39f6459c-5760-4b13-a253-653b8caf6b40
     *
     * @bodyParam answer_text mixed required The answer value. Format depends on question type. Example: See below
     *
     * **Request Body Examples by Question Type:**
     *
     * 1. **MULTIPLE_OPTION** - Single answer ID (string):
     * ```json
     * {
     *   "answer_text": "a3b809b5-ecd2-4378-97aa-65bcf76440ff"
     * }
     * ```
     *
     * 2. **MULTIPLE_SELECT** - Array of answer IDs:
     * ```json
     * {
     *   "answer_text": [
     *     "a3b809b5-ecd2-4378-97aa-65bcf76440ff",
     *     "acfe4113-e996-428e-ac9e-7da6af0f360f"
     *   ]
     * }
     * ```
     *
     * 3. **DRAG_AND_DROP** - Object mapping answer IDs to drop zones:
     * ```json
     * {
     *   "answer_text": {
     *     "a3b809b5-ecd2-4378-97aa-65bcf76440ff": "car",
     *     "acfe4113-e996-428e-ac9e-7da6af0f360f": "truck"
     *   }
     * }
     * ```
     *
     * @param string $studentExamId
     * @param string $questionId
     * @param Request $request
     */
    public function submitAnswer(string $studentExamId, string $questionId, Request $request): JsonResponse
    {
        try {
            $user = $request->user();

            // Validate request
            $validatedData = $request->validate([
                'answer_text' => 'required',
            ]);

            $answerText = $validatedData['answer_text'];

            // Submit the answer - all validations and scoring happen in the service
            $studentAnswer = $this->studentExamService->submitAnswer(
                $user->id,
                $studentExamId,
                $questionId,
                $answerText
            );

            return response()->json([
                'type' => 'SUCCESS',
                'code_status' => 200,
                'message' => 'Answer submitted successfully',
                'result' => new SubmitAnswerResource($studentAnswer)
            ]);

        } catch (\InvalidArgumentException $e) {
            return response()->json([
                'type' => 'ERROR',
                'code_status' => 400,
                'message' => $e->getMessage()
            ], 400);

        } catch (ValidationException $e) {
            return response()->json([
                'type' => 'ERROR',
                'code_status' => 422,
                'message' => 'Validation failed',
                'errors' => $e->errors()
            ], 422);

        } catch (\Exception $e) {
            \Log::error('Error submitting answer:', ['exception' => $e]);
            return response()->json([
                'type' => 'ERROR',
                'code_status' => 500,
                'message' => 'An error occurred while submitting the answer: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Commit Exam at Student.
     *
     * @group Exams
     *
     * Finish an ongoing exam. This endpoint will:
     * - Validate that the student exam exists and belongs to the authenticated user
     * - Verify the exam is in ON_GOING status
     * - Evaluate ALL previously submitted answers for correctness
     * - Calculate the final score based on question types:
     *   * MULTIPLE_OPTION: Check if selected answer is correct
     *   * MULTIPLE_SELECT: Check if all selected answers are correct and all correct answers are selected
     *   * DRAG_AND_DROP: Check if all items are placed in correct drop zones
     * - Update student exam status to PASSED or FAILED based on minimum passing score
     * - Record taken time duration and final score
     * - Mark any unanswered questions as incorrect
     *
     * This endpoint should be called after the student has submitted all their answers
     * using the submitAnswer endpoint.
     *
     * @urlParam studentExamId string required The UUID of the student exam to finish. Example: 550e8400-e29b-41d4-a716-446655440000
     *
     * @param string $studentExamId
     * @param Request $request
     */
    public function commitExam(string $studentExamId, Request $request): JsonResponse
    {
        try {
            $user = $request->user();

            // Commit the exam - all evaluations and scoring happen in the service
            $studentExam = $this->studentExamService->commitExam(
                $user->id,
                $studentExamId
            );

            // Load necessary relationships for response
            $studentExam->load([
                'exam',
                'studentAnswers' => function($query) {
                    $query->withoutGlobalScope('student_exam_has_exam')->with('question.answers');
                }
            ]);

            // Check and award badges after exam completion
            $newBadges = [];
            try {
                $newBadges = $this->badgeService->checkAndAwardBadges(
                    $user->id,
                    $studentExam->exam_id // pass exam_id for sequence-based badge checks
                );
            } catch (\Exception $e) {
                // Log badge check failure but don't fail the exam response
                \Log::warning('Badge check failed after exam commit: ' . $e->getMessage(), [
                    'user_id' => $user->id,
                    'student_exam_id' => $studentExamId,
                ]);
            }

            return response()->json([
                'type' => 'SUCCESS',
                'code_status' => 200,
                'message' => 'Exam finished successfully',
                'result' => new SubmitExamResource($studentExam),
                'new_badges' => $newBadges,
            ]);

        } catch (\InvalidArgumentException $e) {
            return response()->json([
                'type' => 'ERROR',
                'code_status' => 400,
                'message' => $e->getMessage()
            ], 400);

        } catch (\Exception $e) {
            \Log::error('Error finishing exam:', ['exception' => $e]);
            return response()->json([
                'type' => 'ERROR',
                'code_status' => 500,
                'message' => 'An error occurred while finishing the exam: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Result Exam at Student.
     *
     * @group Exams
     *
     * Retrieve the detailed result of a completed exam. This endpoint:
     * - Validates that the student exam exists and belongs to the authenticated user
     * - Verifies the exam has been completed (status is PASSED or FAILED)
     * - Returns complete exam results including:
     *   * Final score and status
     *   * Time duration
     *   * All questions with submitted answers
     *   * Correctness result for each answer
     *   * Correct answers for review
     *
     * This endpoint allows students to review their exam performance after completion.
     *
     * @urlParam studentExamId string required The UUID of the student exam to view. Example: 550e8400-e29b-41d4-a716-446655440000
     *
     * @param string $studentExamId
     * @param Request $request
     */
    public function resultExam(string $studentExamId, Request $request): JsonResponse
    {
        try {
            $user = $request->user();

            // Get exam result
            $studentExam = $this->studentExamService->getExamResult(
                $user->id,
                $studentExamId
            );

            return response()->json([
                'type' => 'SUCCESS',
                'code_status' => 200,
                'message' => 'Exam result retrieved successfully',
                'result' => new SubmitExamResource($studentExam)
            ]);

        } catch (\InvalidArgumentException $e) {
            return response()->json([
                'type' => 'ERROR',
                'code_status' => 400,
                'message' => $e->getMessage()
            ], 400);

        } catch (\Exception $e) {
            \Log::error('Error retrieving exam result:', ['exception' => $e]);
            return response()->json([
                'type' => 'ERROR',
                'code_status' => 500,
                'message' => 'An error occurred while retrieving the exam result: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Result Question at Student.
     *
     * @group Exams
     *
     * Retrieve a specific submitted student answer by student exam ID and question ID.
     * This endpoint:
     * - Validates that the student exam exists and belongs to the authenticated user
     * - Verifies the exam has been completed (status is PASSED or FAILED, not ON GOING)
     * - Returns the specific answer with question details and correct answers
     * - Similar to the result view but for a single question
     *
     * This allows students to review individual answers from completed exams.
     *
     * @urlParam studentExamId string required The UUID of the student exam. Example: 550e8400-e29b-41d4-a716-446655440000
     * @urlParam questionId string required The UUID of the question. Example: 123e4567-e89b-12d3-a456-426614174000
     *
     * @param string $studentExamId
     * @param string $questionId
     * @param Request $request
     */
    public function resultQuestion(string $studentExamId, string $questionId, Request $request): JsonResponse
    {
        try {
            $user = $request->user();

            // Get specific student answer
            $studentAnswer = $this->studentExamService->getQuestionResult(
                $user->id,
                $studentExamId,
                $questionId
            );

            return response()->json([
                'type' => 'SUCCESS',
                'code_status' => 200,
                'message' => 'Student answer retrieved successfully',
                'result' => new StudentAnswerResource($studentAnswer)
            ]);

        } catch (\InvalidArgumentException $e) {
            return response()->json([
                'type' => 'ERROR',
                'code_status' => 400,
                'message' => $e->getMessage()
            ], 400);

        } catch (\Exception $e) {
            \Log::error('Error retrieving student answer:', ['exception' => $e]);
            return response()->json([
                'type' => 'ERROR',
                'code_status' => 500,
                'message' => 'An error occurred while retrieving the student answer: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Start Exercise - Focus on Your Weakness.
     *
     * @group Exams
     *
     * Start an exercise based on the student's weakest categories (up to 3).
     * This endpoint will:
     * - Get the weakest categories for the student
     * - Select 20 random questions from these categories with adaptive distribution:
     *   * **1 category**: 100% (20 questions from that category)
     *   * **2 categories**: 50% each (10 questions from each category)
     *   * **3+ categories**: 50%, 25%, 25% (10, 5, 5 questions from 1st, 2nd, 3rd weakest)
     * - Create a StudentExam record with exam_id = null and status = 'ON_GOING'
     * - Create StudentAnswer records for the selected questions
     * 
     * Validation:
     * - If there's already an ongoing exercise (exam_id is null), return that exercise
     * - If there's an ongoing exam (exam_id is not null), prevent starting the exercise
     *
     * @param Request $request
     */
    public function startExercise(Request $request): JsonResponse
    {
        try {
            $user = $request->user();

            // Start the exercise - all validations happen in the service
            $studentExam = $this->studentExamService->startExercise($user->id);

            // Relationships are already loaded in the service with proper scope handling
            // No need to load again here

            return response()->json([
                'type' => 'SUCCESS',
                'code_status' => 200,
                'message' => 'Exercise started successfully',
                'result' => new StartExamResource($studentExam)
            ]);

        } catch (\InvalidArgumentException $e) {
            return response()->json([
                'type' => 'ERROR',
                'code_status' => 400,
                'message' => $e->getMessage()
            ], 400);

        } catch (\Exception $e) {
            return response()->json([
                'type' => 'ERROR',
                'code_status' => 500,
                'message' => 'An error occurred while starting the exercise: ' . $e->getMessage()
            ], 500);
        }
    }
}
