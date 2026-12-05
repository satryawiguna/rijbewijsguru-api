<?php

namespace App\Http\Controllers\Api;

use App\Enums\PartnerStudentStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\InviteStudentRequest;
use App\Http\Resources\PartnerStudentResource;
use App\Mail\InvitationReminderMail;
use App\Mail\InviteStudentMail;
use App\Mail\PartnerInvitationReminderMail;
use App\Mail\StudentSlotReleasedMail;
use App\Models\PartnerStudent;
use App\Repositories\Contracts\ISubscriptionRepository;
use App\Services\Contracts\ICategoryService;
use App\Services\Contracts\IPartnerStudentService;
use App\Services\Contracts\IPdfExportService;
use App\Services\Contracts\IStudentExamService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;

class PartnerStudentController extends Controller
{
    protected IPartnerStudentService $partnerStudentService;
    protected ISubscriptionRepository $subscriptionRepository;
    protected IStudentExamService $studentExamService;
    protected ICategoryService $categoryService;
    protected IPdfExportService $pdfExportService;

    public function __construct(
        IPartnerStudentService $partnerStudentService,
        ISubscriptionRepository $subscriptionRepository,
        IStudentExamService $studentExamService,
        ICategoryService $categoryService,
        IPdfExportService $pdfExportService
    ) {
        $this->partnerStudentService = $partnerStudentService;
        $this->subscriptionRepository = $subscriptionRepository;
        $this->studentExamService = $studentExamService;
        $this->categoryService = $categoryService;
        $this->pdfExportService = $pdfExportService;
    }

    /**
     * List Partner Students.
     *
     * @group Partner Students
     *
     * Get a list of students associated with the authenticated partner with optional filtering, 
     * searching, sorting and pagination capabilities.
     * When page and limit parameters are not provided, returns all results without pagination.
     *
     * @authenticated
     *
     * @queryParam page integer optional The page number for pagination. When omitted, pagination is disabled. Example: 1
     * @queryParam limit integer optional Number of items per page (max 100). When omitted, pagination is disabled. Example: 15
     * @queryParam status string optional Filter by partner student status (PENDING, ACTIVE, SUSPENDED). Example: ACTIVE
     * @queryParam keyword string optional Search keyword to filter by student email, first name, or last name. Example: john
     * @queryParam sortField string optional Field to sort by (status, created_at, email, first_name, last_name). Example: created_at
     * @queryParam sortOrder string optional Sort order: asc or desc. Example: desc
     *
     * @param Request $request
     * @return \Illuminate\Http\JsonResponse
     */
    public function index(Request $request)
    {
        // Validate request parameters
        $request->validate([
            'page' => 'integer|min:1',
            'limit' => 'integer|min:1|max:100',
            'status' => 'string|in:PENDING,ACTIVE,SUSPENDED',
            'keyword' => 'string|max:255',
            'sortField' => 'string|in:status,created_at,updated_at,email,first_name,last_name',
            'sortOrder' => 'string|in:asc,desc'
        ]);

        $partner = auth()->user();

        // Extract parameters
        $page = $request->input('page');
        $limit = $request->input('limit');
        $keyword = $request->input('keyword');
        $sortField = $request->input('sortField');
        $sortOrder = $request->input('sortOrder', 'desc');

        // Build filters array
        $filters = [];
        if ($request->has('status')) {
            $filters['status'] = $request->input('status');
        }

        // Determine if pagination is requested
        $isPaginated = $page !== null && $limit !== null;

        $partnerStudents = $this->partnerStudentService->listPartnerStudents(
            $partner->id,
            $filters,
            $limit,
            $page,
            $keyword,
            $sortField,
            $sortOrder
        );

        // Get items based on pagination mode
        $items = $isPaginated ? $partnerStudents->items() : $partnerStudents->all();

        // Get the suspend minimum days setting
        $suspendMinimumDays = (int) \App\Models\Setting::where('key', 'partner_student_suspend_minimum_days')->value('value') ?? 30;

        // Enrich each partner student with exam statistics and chance of success
        foreach ($items as $partnerStudent) {
            if ($partnerStudent->student) {
                $studentId = $partnerStudent->student->id;
                
                // Get exam statistics from repository
                $examStats = $this->studentExamService->getDashboardStatistics($studentId);
                
                // Get chance of success (success probability)
                $successProbability = $this->studentExamService->calculateSuccessProbability($studentId);
                
                // Get last exam taken date separately
                $lastExamStats = app(\App\Repositories\Contracts\IStudentExamRepository::class)
                    ->getStudentExamStats($studentId);
                
                // Structure statistics inside a statistics object
                $partnerStudent->statistics = [
                    'total_exams_taken' => $examStats['total_exams'],
                    'passed_exams' => $examStats['passed_exams'],
                    'chance_of_success' => round($successProbability['success_probability']),
                    'last_exam_taken_date' => $lastExamStats['last_exam_taken_date'],
                ];
            } else {
                // If no student relation, set defaults
                $partnerStudent->statistics = [
                    'total_exams_taken' => 0,
                    'passed_exams' => 0,
                    'chance_of_success' => 0,
                    'last_exam_taken_date' => null,
                ];
            }

            // Calculate can_suspend and can_suspend_days_remaining
            $canSuspend = false;
            $daysRemaining = 0;

            if ($partnerStudent->status->value === \App\Enums\PartnerStudentStatus::ACTIVE->value && $partnerStudent->updated_at) {
                $daysSinceUpdate = now()->diffInDays($partnerStudent->updated_at, false);
                $daysRemaining = $suspendMinimumDays - abs($daysSinceUpdate);
                
                // Can suspend if updated_at is more than suspendMinimumDays ago
                if (abs($daysSinceUpdate) >= $suspendMinimumDays) {
                    $canSuspend = true;
                    $daysRemaining = 0;
                } else {
                    $daysRemaining = (int) ceil(max(0, $daysRemaining));
                }
            }

            $partnerStudent->can_suspend = $canSuspend;
            $partnerStudent->can_suspend_days_remaining = $daysRemaining;
        }

        // Return different response format based on pagination mode
        if ($isPaginated) {
            return response()->json([
                'type' => 'SUCCESS',
                'code_status' => 200,
                'result' => PartnerStudentResource::collection($items),
                'pagination' => [
                    'page' => $partnerStudents->currentPage(),
                    'limit' => $partnerStudents->perPage(),
                    'total' => $partnerStudents->total(),
                    'totalPages' => $partnerStudents->lastPage(),
                    'hasMore' => $partnerStudents->hasMorePages()
                ]
            ]);
        } else {
            return response()->json([
                'type' => 'SUCCESS',
                'code_status' => 200,
                'result' => PartnerStudentResource::collection($items)
            ]);
        }
    }

    /**
     * Export Partner's Students to PDF.
     *
     * @group Partner Students
     *
     * Generates a downloadable PDF of the authenticated partner's students with the same
     * filtering, searching and sorting capabilities as the index endpoint.
     *
     * @authenticated
     *
     * @queryParam status string optional Filter by partner student status (PENDING, ACTIVE, SUSPENDED). Example: ACTIVE
     * @queryParam keyword string optional Search keyword to filter by student email, first name, or last name. Example: john
     * @queryParam sortField string optional Field to sort by (status, created_at, email, first_name, last_name). Example: created_at
     * @queryParam sortOrder string optional Sort order: asc or desc. Example: desc
     *
     * @param Request $request
     * @return \Illuminate\Http\JsonResponse
     */
    public function exportPdf(Request $request)
    {
        $request->validate([
            'status'    => 'string|in:PENDING,ACTIVE,SUSPENDED',
            'keyword'   => 'string|max:255',
            'sortField' => 'string|in:status,created_at,updated_at,email,first_name,last_name',
            'sortOrder' => 'string|in:asc,desc',
        ]);

        $partner = auth()->user();
        $partner->load('profile');

        $keyword   = $request->input('keyword');
        $sortField = $request->input('sortField');
        $sortOrder = $request->input('sortOrder', 'desc');

        $filters = [];
        if ($request->has('status')) {
            $filters['status'] = $request->input('status');
        }

        // Fetch all (no pagination for PDF)
        $partnerStudents = $this->partnerStudentService->listPartnerStudents(
            $partner->id,
            $filters,
            null,
            null,
            $keyword,
            $sortField,
            $sortOrder
        );

        $items = $partnerStudents instanceof \Illuminate\Contracts\Pagination\LengthAwarePaginator
            ? $partnerStudents->items()
            : $partnerStudents->all();

        // Enrich with exam statistics
        $suspendMinimumDays = (int) \App\Models\Setting::where('key', 'partner_student_suspend_minimum_days')->value('value') ?? 30;

        foreach ($items as $partnerStudent) {
            if ($partnerStudent->student) {
                $studentId = $partnerStudent->student->id;
                $examStats = $this->studentExamService->getDashboardStatistics($studentId);
                $successProbability = $this->studentExamService->calculateSuccessProbability($studentId);

                $partnerStudent->statistics = [
                    'total_exams_taken'    => $examStats['total_exams'],
                    'passed_count'         => $examStats['passed_exams'],
                    'success_rate_percent' => round($successProbability['success_probability']),
                    'last_exam_taken_date' => $examStats['last_exam_taken_date'] ?? null,
                ];
            } else {
                $partnerStudent->statistics = [
                    'total_exams_taken'    => 0,
                    'passed_count'         => 0,
                    'success_rate_percent' => 0,
                    'last_exam_taken_date' => null,
                ];
            }
        }

        $partnerName = $partner->profile?->partner_name
            ?? trim(($partner->profile?->first_name ?? '') . ' ' . ($partner->profile?->last_name ?? ''))
            ?? $partner->email;

        $students = PartnerStudentResource::collection($items)->toArray(request());

        $displayFilters = [];
        if ($keyword) {
            $displayFilters['keyword'] = $keyword;
        }
        if (!empty($filters['status'])) {
            $displayFilters['status'] = $filters['status'];
        }

        $safeFilename = $this->pdfExportService->generateAndSave(
            'pdf.partner-students',
            [
                'partnerName' => $partnerName,
                'students'    => $students,
                'filters'     => $displayFilters,
            ],
            'mijn-studenten-' . Str::slug($partnerName) . '.pdf',
            'a4',
            'landscape'
        );

        return response()->json([
            'type'        => 'SUCCESS',
            'code_status' => 200,
            'result'      => [
                'download_url' => url('/api/temp-download/' . $safeFilename),
            ],
        ]);
    }

    /**
     * Invite a new student to the partner's account.
     *
     * @group Partner Students
     *
     * Sends an invitation to a new student. Creates a user account if the email doesn't exist,
     * and establishes a partner-student relationship with PENDING status.
     * Validates that the partner has available slots before processing the invitation.
     * Students use 2FA login, so no password is required.
     *
     * @authenticated
     *
     * @bodyParam email string required Student's email address. Must be a valid email. Example: student@example.com
     * @bodyParam first_name string required Student's first name. Example: John
     * @bodyParam last_name string required Student's last name. Example: Doe
     *
     * @response 200 {
     *   "type": "SUCCESS",
     *   "code_status": 200,
     *   "message": "Invitation sent successfully",
     *   "result": {
     *     "id": "550e8400-e29b-41d4-a716-446655440000",
     *     "partner": {
     *       "id": "partner-uuid",
     *       "email": "partner@example.com",
     *       "profile": {
     *         "partner_name": "Rijschool Example"
     *       }
     *     },
     *     "student": {
     *       "id": "student-uuid",
     *       "email": "student@example.com",
     *       "profile": {
     *         "first_name": "John",
     *         "last_name": "Doe"
     *       }
     *     },
     *     "status": "PENDING",
     *     "created_at": "2024-12-02T10:30:00.000000Z"
     *   }
     * }
     *
     * @response 400 {
     *   "type": "ERROR",
     *   "code_status": 400,
     *   "message": "No available slots. Please upgrade your subscription or release an existing slot."
     * }
     *
     * @response 409 {
     *   "type": "ERROR",
     *   "code_status": 409,
     *   "message": "This student is already invited or active in your account."
     * }
     *
     * @param InviteStudentRequest $request
     * @return \Illuminate\Http\JsonResponse
     */
    public function invite(InviteStudentRequest $request)
    {
        try {
            DB::beginTransaction();

            $partner = auth()->user();
            $partner->load('profile');
            $locale = app()->getLocale();
            
            // Extract locale if it contains region code (e.g., en-US -> en)
            if (strpos($locale, '-') !== false) {
                $locale = explode('-', $locale)[0];
            }

            // Get partner's active subscription with plan
            $subscription = $this->subscriptionRepository->findActiveByUserId($partner->id);

            if (!$subscription) {
                return response()->json([
                    'type' => 'ERROR',
                    'code_status' => 400,
                    'message' => 'No active subscription found. Please subscribe to a plan first.',
                ], 400);
            }

            // Validate that the subscription is for a B2B plan
            if (!$subscription->plan || $subscription->plan->type !== 'B2B') {
                return response()->json([
                    'type' => 'ERROR',
                    'code_status' => 403,
                    'message' => 'Only B2B plan subscribers can invite students. Please upgrade to a B2B plan.',
                ], 403);
            }

            // Check if partner has available slots
            $activeStudentsCount = $this->partnerStudentService->listPartnerStudents(
                $partner->id,
                ['status' => PartnerStudentStatus::ACTIVE->value]
            )->count();

            if ($activeStudentsCount >= $subscription->total_slot) {
                return response()->json([
                    'type' => 'ERROR',
                    'code_status' => 400,
                    'message' => 'No available slots. Please upgrade your subscription or release an existing slot.',
                ], 400);
            }

            // Invite student using service
            $result = $this->partnerStudentService->inviteStudent(
                $partner->id,
                $request->only(['email', 'first_name', 'last_name']),
                $locale
            );

            if (!$result['success']) {
                return response()->json([
                    'type' => 'ERROR',
                    'code_status' => $result['error']['code'],
                    'message' => $result['error']['message'],
                ], $result['error']['code']);
            }

            $partnerStudent = $result['data']['partner_student'];
            $student = $result['data']['student'];
            $isNewUser = $result['data']['is_new_user'];

            // Load relationships for response
            $partnerStudent->load(['partner.profile', 'student.profile']);

            // Send appropriate email based on user status
            $studentName = $request->first_name . ' ' . $request->last_name;
            $partnerName = $partner->profile?->partner_name ?? $partner->email;
            
            // Students (B2C) will verify their email automatically on OTP login
            // No need to send separate verification email
            
            // Always send invitation email
            Mail::to($student->email)->send(
                new InviteStudentMail($studentName, $partnerName, $partnerStudent->id, $locale)
            );

            DB::commit();

            return response()->json([
                'type' => 'SUCCESS',
                'code_status' => 200,
                'message' => 'Invitation sent successfully',
                'result' => [
                    'id' => $partnerStudent->id,
                    'partner' => [
                        'id' => $partner->id,
                        'email' => $partner->email,
                        'profile' => [
                            'partner_name' => $partner->profile?->partner_name ?? '',
                        ],
                    ],
                    'student' => [
                        'id' => $student->id,
                        'email' => $student->email,
                        'profile' => [
                            'first_name' => $student->profile?->first_name ?? '',
                            'last_name' => $student->profile?->last_name ?? '',
                        ],
                    ],
                    'status' => $partnerStudent->status,
                    'created_at' => $partnerStudent->created_at,
                ],
            ], 200);
        } catch (\Exception $e) {
            DB::rollBack();

            return response()->json([
                'type' => 'ERROR',
                'code_status' => 500,
                'message' => 'Failed to send invitation: ' . $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Release a student slot.
     *
     * @group Partner Students
     *
     * Releases a student slot by setting the partner-student relationship status to SUSPENDED.
     * This makes the slot available for new invitations and sends a notification email to the student.
     * Students can only be suspended if they have been active for the minimum required days (configurable via settings).
     *
     * @authenticated
     *
     * @urlParam id string required The UUID of the partner student relationship. Example: 550e8400-e29b-41d4-a716-446655440000
     *
     * @response 200 {
     *   "type": "SUCCESS",
     *   "code_status": 200,
     *   "message": "Student slot successfully released",
     *   "result": {
     *     "id": "550e8400-e29b-41d4-a716-446655440000",
     *     "partner_id": "partner-uuid",
     *     "student_id": "student-uuid",
     *     "status": "SUSPENDED",
     *     "updated_at": "2024-12-02T10:30:00.000000Z"
     *   }
     * }
     *
     * @response 404 {
     *   "type": "ERROR",
     *   "code_status": 404,
     *   "message": "Partner student relationship not found."
     * }
     *
     * @response 403 {
     *   "type": "ERROR",
     *   "code_status": 403,
     *   "message": "You are not authorized to release this student slot."
     * }
     *
     * @response 400 {
     *   "type": "ERROR",
     *   "code_status": 400,
     *   "message": "This student slot is already suspended."
     * }
     *
     * @response 400 {
     *   "type": "ERROR",
     *   "code_status": 400,
     *   "message": "Cannot suspend this student yet. You must wait X more day(s) before suspending this student.",
     *   "days_remaining": 15
     * }
     *
     * @param string $id
     * @return \Illuminate\Http\JsonResponse
     */
    public function releaseSlot(string $id)
    {
        try {
            DB::beginTransaction();

            $partner = auth()->user();

            // Find the partner student relationship
            $partnerStudent = PartnerStudent::with(['student.profile', 'partner.profile'])
                ->find($id);

            if (!$partnerStudent) {
                return response()->json([
                    'type' => 'ERROR',
                    'code_status' => 404,
                    'message' => 'Partner student relationship not found.',
                ], 404);
            }

            // Verify that the authenticated partner owns this relationship
            if ($partnerStudent->partner_id !== $partner->id) {
                return response()->json([
                    'type' => 'ERROR',
                    'code_status' => 403,
                    'message' => 'You are not authorized to release this student slot.',
                ], 403);
            }

            // Check if already suspended
            if ($partnerStudent->status === PartnerStudentStatus::SUSPENDED->value) {
                return response()->json([
                    'type' => 'ERROR',
                    'code_status' => 400,
                    'message' => 'This student slot is already suspended.',
                ], 400);
            }

            // Check if student can be suspended based on minimum days requirement
            if ($partnerStudent->status->value === PartnerStudentStatus::ACTIVE->value) {
                $suspendMinimumDays = (int) \App\Models\Setting::where('key', 'partner_student_suspend_minimum_days')->value('value') ?? 30;
                
                if ($partnerStudent->updated_at) {
                    $daysSinceUpdate = abs(now()->diffInDays($partnerStudent->updated_at, false));
                    
                    if ($daysSinceUpdate < $suspendMinimumDays) {
                        $daysRemaining = ceil($suspendMinimumDays - $daysSinceUpdate);
                        return response()->json([
                            'type' => 'ERROR',
                            'code_status' => 400,
                            'message' => __('messages.partner_student.cannot_suspend_yet', ['days' => $daysRemaining]),
                            'days_remaining' => $daysRemaining,
                        ], 400);
                    }
                }
            }

            // Update status to SUSPENDED
            $partnerStudent->status = PartnerStudentStatus::SUSPENDED->value;
            $partnerStudent->save();

            // Send email notification to student
            $studentName = ($partnerStudent->student->profile->first_name ?? '') . ' ' . ($partnerStudent->student->profile->last_name ?? '');
            $partnerName = $partnerStudent->partner->profile->partner_name ?? $partnerStudent->partner->email;
            $releasedDate = now()->format('d-m-Y');

            Mail::to($partnerStudent->student->email)->send(
                new StudentSlotReleasedMail($studentName, $partnerName, $releasedDate)
            );

            DB::commit();

            return response()->json([
                'type' => 'SUCCESS',
                'code_status' => 200,
                'message' => 'Student slot successfully released',
                'result' => [
                    'id' => $partnerStudent->id,
                    'partner_id' => $partnerStudent->partner_id,
                    'student_id' => $partnerStudent->student_id,
                    'status' => $partnerStudent->status,
                    'updated_at' => $partnerStudent->updated_at,
                ],
            ], 200);
        } catch (\Exception $e) {
            DB::rollBack();

            return response()->json([
                'type' => 'ERROR',
                'code_status' => 500,
                'message' => 'Failed to release student slot: ' . $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Get student performance details.
     *
     * @group Partner Students
     *
     * Retrieves detailed performance metrics and category breakdown for a specific student.
     * Includes success probability, exam statistics, category performance, weakest categories,
     * and personalized recommendations.
     *
     * @authenticated
     *
     * @urlParam id string required The UUID of the partner_student relationship. Example: 550e8400-e29b-41d4-a716-446655440000
     *
     * @response 200 {
     *   "type": "SUCCESS",
     *   "code_status": 200,
     *   "result": {
     *     "student_id": "550e8400-e29b-41d4-a716-446655440000",
     *     "name": "Frans Bauer",
     *     "email": "frans@bauer.com",
     *     "success_probability": 37,
     *     "total_exams": 50,
     *     "passed_exams": 20,
     *     "categories": [
     *       {
     *         "name": "Verkeersborden & verkeersregels",
     *         "emoji": "🚦",
     *         "correct_rate": 45,
     *         "color": "red",
     *         "total_questions": 150,
     *         "correct_answers": 67
     *       }
     *     ],
     *     "weakest_categories": [
     *       "🅿️ Wetgeving & bijzondere omstandigheden",
     *       "🚦 Verkeersborden & verkeersregels"
     *     ],
     *     "recommendation": "Frans Bauer vindt ... nog wat lastig."
     *   }
     * }
     *
     * @response 404 {
     *   "type": "ERROR",
     *   "code_status": 404,
     *   "message": "Student not found or not associated with this partner."
     * }
     *
     * @param string $id
     * @return \Illuminate\Http\JsonResponse
     */
    public function performance(string $id)
    {
        try {
            $partner = auth()->user();

            // Verify the partner_student relationship exists and belongs to this partner
            $partnerStudent = PartnerStudent::where('id', $id)
                ->where('partner_id', $partner->id)
                ->where('status', PartnerStudentStatus::ACTIVE->value)
                ->with('student.profile')
                ->first();

            if (!$partnerStudent) {
                return response()->json([
                    'type' => 'ERROR',
                    'code_status' => 404,
                    'message' => 'Student not found or not associated with this partner.',
                ], 404);
            }

            $student = $partnerStudent->student;
            
            // Get success probability and exam stats
            $probability = $this->studentExamService->calculateSuccessProbability($student->id);
            
            // Get all categories
            $allCategories = $this->categoryService->listCategories();
            
            // Get categories with student performance data
            $categoriesWithPerformance = $this->categoryService->listCategoriesForStudent($student->id);
            
            // Get weakest categories
            $weakestCategories = $this->categoryService->getWeakestCategories($student->id);
            
            // Create a map of student performance data by category name
            $performanceMap = $categoriesWithPerformance->keyBy('name');
            
            // Format categories data - show all categories, with performance data when available
            $categories = $allCategories->map(function ($category) use ($performanceMap) {
                // Get performance data if student has attempted this category
                $performance = $performanceMap->get($category->name);
                $totalQuestions = $performance ? $performance->questions_count : 0;
                $correctAnswers = $performance ? $performance->correct_answer_count : 0;
                
                $correctRate = $totalQuestions > 0 
                    ? round(($correctAnswers / $totalQuestions) * 100)
                    : 0;
                
                return [
                    'name' => $category->name,
                    'emoji' => $category->icon ?? '📚',
                    'correct_rate' => $correctRate,
                    'color' => $category->color ?? 'gray',
                    'total_questions' => $totalQuestions,
                    'correct_answers' => $correctAnswers,
                ];
            })->values();
            
            // Format weakest categories for display
            $weakestCategoriesFormatted = $weakestCategories->map(function ($categoryData) use ($allCategories) {
                // Find the full category to get icon
                $category = $allCategories->firstWhere('name', $categoryData['name']);
                $icon = $category ? ($category->icon ?? '📚') : '📚';
                return $icon . ' ' . $categoryData['name'];
            })->toArray();
            
            // Generate personalized recommendation
            $firstName = $student->profile?->first_name ?? 'De leerling';
            $lastName = $student->profile?->last_name ?? '';
            $fullName = trim($firstName . ' ' . $lastName);
            
            $recommendation = $this->generateRecommendation(
                $fullName,
                $weakestCategoriesFormatted,
                $probability['success_probability']
            );
            
            return response()->json([
                'type' => 'SUCCESS',
                'code_status' => 200,
                'result' => [
                    'student_id' => $student->id,
                    'name' => $fullName,
                    'email' => $student->email,
                    'success_probability' => round($probability['success_probability']),
                    'total_exams' => $probability['total_exams_taken'],
                    'passed_exams' => $probability['passed_exams'],
                    'categories' => $categories,
                    'weakest_categories' => $weakestCategoriesFormatted,
                    'recommendation' => $recommendation,
                ],
            ], 200);
        } catch (\Exception $e) {
            Log::error('Failed to get student performance', [
                'student_id' => $id,
                'partner_id' => auth()->id(),
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString()
            ]);

            return response()->json([
                'type' => 'ERROR',
                'code_status' => 500,
                'message' => 'Failed to retrieve student performance: ' . $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Export Student Progress Detail to PDF.
     *
     * @group Partner Students
     *
     * Generates a downloadable PDF containing the detailed performance metrics and
     * category breakdown for a specific student enrolled under the authenticated partner.
     *
     * @authenticated
     *
     * @urlParam id string required The UUID of the partner_student relationship. Example: 550e8400-e29b-41d4-a716-446655440000
     *
     * @param string $id
     * @return \Illuminate\Http\JsonResponse
     */
    public function exportPerformancePdf(string $id)
    {
        try {
            $partner = auth()->user();

            $partnerStudent = PartnerStudent::where('id', $id)
                ->where('partner_id', $partner->id)
                ->where('status', PartnerStudentStatus::ACTIVE->value)
                ->with('student.profile')
                ->first();

            if (!$partnerStudent) {
                return response()->json([
                    'type' => 'ERROR',
                    'code_status' => 404,
                    'message' => 'Student not found or not associated with this partner.',
                ], 404);
            }

            $student = $partnerStudent->student;

            // Get success probability and exam stats
            $probability = $this->studentExamService->calculateSuccessProbability($student->id);

            // Get all categories
            $allCategories = $this->categoryService->listCategories();

            // Get categories with student performance data
            $categoriesWithPerformance = $this->categoryService->listCategoriesForStudent($student->id);

            // Get weakest categories
            $weakestCategories = $this->categoryService->getWeakestCategories($student->id);

            // Create a map of student performance data by category name
            $performanceMap = $categoriesWithPerformance->keyBy('name');

            // Format categories data
            $categories = $allCategories->map(function ($category) use ($performanceMap) {
                $performance = $performanceMap->get($category->name);
                $totalQuestions = $performance ? $performance->questions_count : 0;
                $correctAnswers = $performance ? $performance->correct_answer_count : 0;

                $correctRate = $totalQuestions > 0
                    ? round(($correctAnswers / $totalQuestions) * 100)
                    : 0;

                return [
                    'name' => $category->name,
                    'emoji' => $category->icon ?? '📚',
                    'correct_rate' => $correctRate,
                    'color' => $category->color ?? 'gray',
                    'total_questions' => $totalQuestions,
                    'correct_answers' => $correctAnswers,
                ];
            })->values();

            // Format weakest categories for display
            $weakestCategoriesFormatted = $weakestCategories->map(function ($categoryData) use ($allCategories) {
                $category = $allCategories->firstWhere('name', $categoryData['name']);
                $icon = $category ? ($category->icon ?? '📚') : '📚';
                return $icon . ' ' . $categoryData['name'];
            })->toArray();

            // Generate personalized recommendation
            $firstName = $student->profile?->first_name ?? 'De leerling';
            $lastName = $student->profile?->last_name ?? '';
            $fullName = trim($firstName . ' ' . $lastName);

            $recommendation = $this->generateRecommendation(
                $fullName,
                $weakestCategoriesFormatted,
                $probability['success_probability']
            );

            $safeFilename = $this->pdfExportService->generateAndSave(
                'pdf.student-progress-detail',
                [
                    'name'                => $fullName,
                    'email'               => $student->email,
                    'successProbability'  => round($probability['success_probability']),
                    'totalExams'          => $probability['total_exams_taken'],
                    'passedExams'         => $probability['passed_exams'],
                    'categories'          => $categories,
                    'weakestCategories'   => $weakestCategoriesFormatted,
                    'recommendation'      => $recommendation,
                ],
                'voortgangsrapport-' . Str::slug($fullName) . '.pdf'
            );

            return response()->json([
                'type'        => 'SUCCESS',
                'code_status' => 200,
                'result'      => [
                    'download_url' => url('/api/temp-download/' . $safeFilename),
                ],
            ]);
        } catch (\Exception $e) {
            Log::error('Failed to export student performance PDF', [
                'student_id' => $id,
                'partner_id' => auth()->id(),
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString()
            ]);

            return response()->json([
                'type' => 'ERROR',
                'code_status' => 500,
                'message' => 'Failed to export student performance PDF: ' . $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Generate personalized recommendation for a student.
     *
     * @param string $studentName
     * @param array $weakestCategories
     * @param float $successProbability
     * @return string
     */
    private function generateRecommendation(string $studentName, array $weakestCategories, float $successProbability): string
    {
        if (empty($weakestCategories)) {
            if ($successProbability >= 80) {
                return "{$studentName} doet het uitstekend! Blijf zo doorgaan en de rijexamen succes komt steeds dichterbij.";
            } elseif ($successProbability >= 60) {
                return "{$studentName} is goed op weg. Blijf regelmatig oefenen om de kennis scherp te houden.";
            } else {
                return "{$studentName} kan baat hebben bij meer oefening. Moedig aan om regelmatig te blijven oefenen.";
            }
        }
        
        $weakestCategoriesText = count($weakestCategories) > 1 
            ? implode(' en ', array_slice($weakestCategories, 0, 2))
            : $weakestCategories[0];
        
        return "{$studentName} vindt {$weakestCategoriesText} nog wat lastig. Besteed hier samen extra aandacht aan tijdens de rijlessen — dat helpt zijn slagingskans!";
    }

    /**
     * Accept partner invitation.
     *
     * @group Partner Students
     *
     * Allows a student to accept a partner's invitation without authentication.
     * If the student has an active B2C subscription, it will be automatically canceled 
     * before accepting the invitation. The partner-student status will be updated to ACTIVE.
     * Validates that the partner still has available slots before accepting.
     *
     * @unauthenticated
     *
     * @urlParam id string required The UUID of the partner student relationship (invitation ID). Example: 550e8400-e29b-41d4-a716-446655440000
     *
     * @response 200 {
     *   "type": "SUCCESS",
     *   "code_status": 200,
     *   "message": "Invitation accepted successfully",
     *   "result": {
     *     "id": "550e8400-e29b-41d4-a716-446655440000",
     *     "partner_id": "partner-uuid",
     *     "student_id": "student-uuid",
     *     "status": "ACTIVE",
     *     "canceled_subscription": true,
     *     "partner": {
     *       "id": "partner-uuid",
     *       "email": "partner@example.com",
     *       "profile": {
     *         "partner_name": "Rijschool Example"
     *       }
     *     },
     *     "updated_at": "2024-12-03T10:30:00.000000Z"
     *   }
     * }
     *
     * @response 404 {
     *   "type": "ERROR",
     *   "code_status": 404,
     *   "message": "Invitation not found."
     * }
     *
     * @response 410 {
     *   "type": "ERROR",
     *   "code_status": 410,
     *   "message": "This invitation has expired. Please contact the partner for a new invitation."
     * }
     *
     * @response 400 {
     *   "type": "ERROR",
     *   "code_status": 400,
     *   "message": "This invitation has already been accepted."
     * }
     *
     * @response 400 {
     *   "type": "ERROR",
     *   "code_status": 400,
     *   "message": "No available slots. The partner has reached their student limit. Please contact the partner."
     * }
     *
     * @param string $id
     * @return \Illuminate\Http\JsonResponse
     */
    /**
     * Resend a student invitation.
     *
     * @group Partner Students
     *
     * Resends the invitation email to a student and resets the invitation expiry to 30 days from now.
     * Only PENDING invitations can be resent.
     *
     * @authenticated
     *
     * @urlParam id string required The UUID of the partner student relationship (invitation ID). Example: 550e8400-e29b-41d4-a716-446655440000
     *
    * @response 200 {
    *   "type": "SUCCESS",
    *   "code_status": 200,
    *   "message": "Invitation resent successfully",
    *   "result": {
    *     "id": "8385f82a-b8a4-4561-9100-cc7fca4f9daf",
    *     "status": "PENDING",
    *     "invitation_expires_at": "2026-05-16 09:21:23"
    *   }
    * }
    *
    * @response 404 {
    *   "type": "ERROR",
    *   "code_status": 404,
    *   "message": "Invitation not found."
    * }
    *
    * @response 400 {
    *   "type": "ERROR",
    *   "code_status": 400,
    *   "message": "Only pending invitations can be resent."
    * }
    *
    * @response 403 {
    *   "type": "ERROR",
    *   "code_status": 403,
    *   "message": "You are not authorized to resend this invitation."
    * }
    *
    * @response 401 {
    *   "type": "ERROR",
    *   "code_status": 401,
    *   "message": "Unauthenticated."
    * }
    *
    * @response 500 {
    *   "type": "ERROR",
    *   "code_status": 500,
    *   "message": "Failed to resend invitation: <error message>"
    * }
     *
     * @param string $id
     * @return \Illuminate\Http\JsonResponse
     */
    public function resendInvitation(string $id)
    {
        try {
            DB::beginTransaction();

            $partner = auth()->user();
            $partner->load('profile');
            $locale = app()->getLocale();

            if (strpos($locale, '-') !== false) {
                $locale = explode('-', $locale)[0];
            }

            $result = $this->partnerStudentService->resendInvitation($id, $partner->id);

            if (!$result['success']) {
                return response()->json([
                    'type' => 'ERROR',
                    'code_status' => $result['error']['code'],
                    'message' => $result['error']['message'],
                ], $result['error']['code']);
            }

            $partnerStudent = $result['data']['partner_student'];

            $studentName = trim(
                ($partnerStudent->student->profile->first_name ?? '') . ' ' .
                ($partnerStudent->student->profile->last_name ?? '')
            );
            $partnerName = $partner->profile?->partner_name ?? $partner->email;

            Mail::to($partnerStudent->student->email)->send(
                new InviteStudentMail($studentName, $partnerName, $partnerStudent->id, $locale)
            );

            DB::commit();

            return response()->json([
                'type' => 'SUCCESS',
                'code_status' => 200,
                'message' => 'Invitation resent successfully',
                'result' => [
                    'id' => $partnerStudent->id,
                    'status' => $partnerStudent->status,
                    'invitation_expires_at' => $partnerStudent->invitation_expires_at,
                ],
            ], 200);
        } catch (\Exception $e) {
            DB::rollBack();

            return response()->json([
                'type' => 'ERROR',
                'code_status' => 500,
                'message' => 'Failed to resend invitation: ' . $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Accept partner invitation.
     *
     * @group Partner Students
     *
     * Allows a student to accept a partner's invitation without authentication.
     * If the student has an active B2C subscription, it will be automatically canceled
     * before accepting the invitation. The partner-student status will be updated to ACTIVE.
     *
     * @unauthenticated
     *
     * @urlParam id string required The UUID of the partner student relationship (invitation ID). Example: 550e8400-e29b-41d4-a716-446655440000
     *
     * @param string $id
     * @return \Illuminate\Http\JsonResponse
     */
    public function acceptInvitation(string $id)
    {
        try {
            DB::beginTransaction();

            // Find the invitation to get the student ID
            $partnerStudent = PartnerStudent::find($id);

            if (!$partnerStudent) {
                return response()->json([
                    'type' => 'ERROR',
                    'code_status' => 404,
                    'message' => 'Invitation not found.',
                ], 404);
            }

            // Accept invitation using service (pass the student ID from the invitation)
            $result = $this->partnerStudentService->acceptInvitation($id, $partnerStudent->student_id);

            if (!$result['success']) {
                return response()->json([
                    'type' => 'ERROR',
                    'code_status' => $result['error']['code'],
                    'message' => $result['error']['message'],
                ], $result['error']['code']);
            }

            $partnerStudent = $result['data']['partner_student'];
            $canceledSubscription = $result['data']['canceled_subscription'];

            DB::commit();

            return response()->json([
                'type' => 'SUCCESS',
                'code_status' => 200,
                'message' => 'Invitation accepted successfully',
                'result' => [
                    'id' => $partnerStudent->id,
                    'partner_id' => $partnerStudent->partner_id,
                    'student_id' => $partnerStudent->student_id,
                    'status' => $partnerStudent->status,
                    'canceled_subscription' => $canceledSubscription,
                    'partner' => [
                        'id' => $partnerStudent->partner->id,
                        'email' => $partnerStudent->partner->email,
                        'profile' => [
                            'partner_name' => $partnerStudent->partner->profile?->partner_name ?? '',
                        ],
                    ],
                    'updated_at' => $partnerStudent->updated_at ?? now(),
                ],
            ], 200);
        } catch (\Exception $e) {
            DB::rollBack();

            Log::error('Failed to accept invitation', [
                'invitation_id' => $id,
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString()
            ]);

            return response()->json([
                'type' => 'ERROR',
                'code_status' => 500,
                'message' => 'Failed to accept invitation: ' . $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Manually send an invitation reminder to a student and partner.
     *
     * @group Partner Students
     *
     * Sends the invitation reminder email to the student and a notification email to the partner.
     * Only PENDING invitations can receive a manual reminder.
     *
     * @authenticated
     *
     * @urlParam id string required The UUID of the partner student relationship (invitation ID). Example: 550e8400-e29b-41d4-a716-446655440000
     *
     * @response 200 {
     *   "type": "SUCCESS",
     *   "code_status": 200,
     *   "message": "Invitation reminder sent successfully"
     * }
     *
     * @response 404 {
     *   "type": "ERROR",
     *   "code_status": 404,
     *   "message": "Invitation not found."
     * }
     *
     * @response 403 {
     *   "type": "ERROR",
     *   "code_status": 403,
     *   "message": "You are not authorized to send a reminder for this invitation."
     * }
     *
     * @response 400 {
     *   "type": "ERROR",
     *   "code_status": 400,
     *   "message": "Only pending invitations can receive a reminder."
     * }
     *
     * @param string $id
     * @return \Illuminate\Http\JsonResponse
     */
    public function sendInvitationReminder(string $id)
    {
        try {
            $partner = auth()->user();
            $partner->load('profile');

            $partnerStudent = PartnerStudent::with(['student.profile', 'partner.profile'])
                ->find($id);

            if (!$partnerStudent) {
                return response()->json([
                    'type' => 'ERROR',
                    'code_status' => 404,
                    'message' => 'Invitation not found.',
                ], 404);
            }

            if ($partnerStudent->partner_id !== $partner->id) {
                return response()->json([
                    'type' => 'ERROR',
                    'code_status' => 403,
                    'message' => 'You are not authorized to send a reminder for this invitation.',
                ], 403);
            }

            if ($partnerStudent->status->value !== PartnerStudentStatus::PENDING->value) {
                return response()->json([
                    'type' => 'ERROR',
                    'code_status' => 400,
                    'message' => 'Only pending invitations can receive a reminder.',
                ], 400);
            }

            $student = $partnerStudent->student;
            $studentName = trim(
                ($student->profile->first_name ?? '') . ' ' .
                ($student->profile->last_name ?? '')
            );
            $partnerName = $partner->profile?->partner_name ?? $partner->email;
            $invitedOn = $partnerStudent->created_at->format('d-m-Y');
            $expiresOn = $partnerStudent->invitation_expires_at
                ? \Carbon\Carbon::parse($partnerStudent->invitation_expires_at)->format('d-m-Y')
                : '-';

            $locale = $student->profile->locale ?? 'nl';
            app()->setLocale($locale);

            Mail::to($student->email)->send(
                new InvitationReminderMail($studentName, $partnerName, $partnerStudent->id, $locale)
            );

            $partnerLocale = $partner->profile?->locale ?? 'nl';
            app()->setLocale($partnerLocale);

            Mail::to($partner->email)->send(
                new PartnerInvitationReminderMail(
                    $partnerName,
                    $studentName,
                    $student->email,
                    $invitedOn,
                    $expiresOn
                )
            );

            return response()->json([
                'type' => 'SUCCESS',
                'code_status' => 200,
                'message' => 'Invitation reminder sent successfully',
            ], 200);
        } catch (\Exception $e) {
            Log::error('Failed to send manual invitation reminder', [
                'invitation_id' => $id,
                'partner_id' => auth()->id(),
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString(),
            ]);

            return response()->json([
                'type' => 'ERROR',
                'code_status' => 500,
                'message' => 'Failed to send invitation reminder: ' . $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Impersonate Student.
     *
     * @group Partner Students
     *
     * Allows a partner to impersonate (log in as) their active student.
     * Returns an API token that can be used to act on behalf of the student.
     * Only works for students with an ACTIVE partner-student relationship.
     *
     * @authenticated
     *
     * @urlParam id string required The UUID of the partner student relationship. Example: 550e8400-e29b-41d4-a716-446655440000
     *
     * @response 200 {
     *   "type": "SUCCESS",
     *   "code_status": 200,
     *   "result": {
     *     "id": "student-uuid",
     *     "email": "student@example.com",
     *     "profile": {
     *       "first_name": "John",
     *       "last_name": "Doe"
     *     },
     *     "roles": ["student"],
     *     "permissions": [],
     *     "access_token": "sanctum-token-string"
     *   }
     * }
     *
     * @response 404 {
     *   "type": "ERROR",
     *   "code_status": 404,
     *   "message": "Student not found or not associated with this partner."
     * }
     *
     * @response 403 {
     *   "type": "ERROR",
     *   "code_status": 403,
     *   "message": "You are not authorized to impersonate this student."
     * }
     *
     * @param string $id
     * @return \Illuminate\Http\JsonResponse
     */
    public function impersonate(string $id)
    {
        try {
            $partner = auth()->user();

            // Verify the partner-student relationship exists and belongs to this partner
            $partnerStudent = PartnerStudent::where('id', $id)
                ->where('partner_id', $partner->id)
                ->where('status', PartnerStudentStatus::ACTIVE->value)
                ->with('student.profile')
                ->first();

            if (!$partnerStudent) {
                return response()->json([
                    'type' => 'ERROR',
                    'code_status' => 404,
                    'message' => 'Student not found or not associated with this partner.',
                ], 404);
            }

            $student = $partnerStudent->student;

            // Check if student account is enabled
            if (!$student->is_enable) {
                return response()->json([
                    'type' => 'ERROR',
                    'code_status' => 403,
                    'message' => 'Cannot impersonate this student because their account is disabled.',
                ], 403);
            }

            // Create a Sanctum API token for the student
            $token = $student->createToken('impersonate-token')->plainTextToken;

            return response()->json([
                'type' => 'SUCCESS',
                'code_status' => 200,
                'result' => [
                    'id' => $student->id,
                    'email' => $student->email,
                    'profile' => $student->profile,
                    'email_verified_at' => $student->email_verified_at,
                    'roles' => $student->getRoleNames(),
                    'permissions' => $student->getAllPermissions()->pluck('name'),
                    'access_token' => $token,
                ],
            ], 200);
        } catch (\Exception $e) {
            Log::error('Failed to impersonate student', [
                'partner_student_id' => $id,
                'partner_id' => auth()->id(),
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString(),
            ]);

            return response()->json([
                'type' => 'ERROR',
                'code_status' => 500,
                'message' => 'Failed to impersonate student: ' . $e->getMessage(),
            ], 500);
        }
    }
}
