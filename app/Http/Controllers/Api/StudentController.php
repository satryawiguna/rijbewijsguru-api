<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\UserResource;
use App\Repositories\Contracts\IPartnerStudentRepository;
use App\Repositories\Contracts\IStudentExamRepository;
use App\Repositories\Contracts\ISubscriptionRepository;
use App\Services\Contracts\IPdfExportService;
use App\Services\Contracts\IUserService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * @tags Dashboard
 */
class StudentController extends Controller
{
    protected IUserService $userService;
    protected ISubscriptionRepository $subscriptionRepository;
    protected IPartnerStudentRepository $partnerStudentRepository;
    protected IStudentExamRepository $studentExamRepository;
    protected IPdfExportService $pdfExportService;

    public function __construct(
        IUserService $userService,
        ISubscriptionRepository $subscriptionRepository,
        IPartnerStudentRepository $partnerStudentRepository,
        IStudentExamRepository $studentExamRepository,
        IPdfExportService $pdfExportService
    ) {
        $this->userService = $userService;
        $this->subscriptionRepository = $subscriptionRepository;
        $this->partnerStudentRepository = $partnerStudentRepository;
        $this->studentExamRepository = $studentExamRepository;
        $this->pdfExportService = $pdfExportService;
        $this->partnerStudentRepository = $partnerStudentRepository;
        $this->studentExamRepository = $studentExamRepository;
    }

    /**
     * List Students at Admin.
     *
     * @group Admin Dashboard
     *
     * Get a list of student users with optional filtering, searching, sorting and pagination.
     * When page and limit parameters are not provided, returns all results without pagination.
     * Requires authentication.
     *
     * @queryParam page integer optional The page number for pagination. When omitted, pagination is disabled. Example: 1
     * @queryParam limit integer optional Number of items per page (max 100). When omitted, pagination is disabled. Example: 15
     * @queryParam is_enable boolean optional Filter by enabled status. Example: true
     * @queryParam email_verified boolean optional Filter by email verification status. Example: true
     * @queryParam partner_id string optional Filter students enrolled under a specific partner (UUID). Example: 550e8400-e29b-41d4-a716-446655440000
     * @queryParam partner_student_status string optional Filter by partner enrollment status (PENDING, ACTIVE, SUSPENDED). Can be combined with partner_id. Example: ACTIVE
     * @queryParam keyword string optional Search by email, first name, or last name. Example: john
     * @queryParam sortField string optional Field to sort by (email, first_name, last_name, created_at, is_enable). Example: created_at
     * @queryParam sortOrder string optional Sort order: asc or desc. Example: desc
     *
     * @param Request $request
     */
    public function index(Request $request)
    {
        $request->validate([
            'page'                   => 'integer|min:1',
            'limit'                  => 'integer|min:1|max:100',
            'is_enable'              => 'boolean',
            'email_verified'         => 'boolean',
            'partner_id'             => 'string|uuid',
            'partner_student_status' => 'string|in:PENDING,ACTIVE,SUSPENDED',
            'keyword'                => 'string|max:255',
            'sortField'              => 'string|in:email,first_name,last_name,created_at,is_enable',
            'sortOrder'              => 'string|in:asc,desc',
            'created_at_from'        => 'date',
            'created_at_to'          => 'date|after_or_equal:created_at_from',
        ]);

        $page      = $request->input('page');
        $limit     = $request->input('limit');
        $keyword   = $request->input('keyword');
        $sortField = $request->input('sortField');
        $sortOrder = $request->input('sortOrder', 'desc');

        $filters = ['role' => 'student'];

        if ($request->has('is_enable')) {
            $filters['is_enable'] = $request->boolean('is_enable');
        }
        if ($request->has('email_verified')) {
            $filters['email_verified'] = $request->boolean('email_verified');
        }
        if ($request->has('partner_id')) {
            $filters['partner_id'] = $request->input('partner_id');
        }
        if ($request->has('partner_student_status')) {
            $filters['partner_student_status'] = $request->input('partner_student_status');
        }
        if ($request->has('created_at_from')) {
            $filters['created_at_from'] = $request->input('created_at_from');
        }
        if ($request->has('created_at_to')) {
            $filters['created_at_to'] = $request->input('created_at_to');
        }

        // Eager load subscription and partner_student data for every student in the list
        $filters['with'] = ['subscriptions.plan', 'enrolledPartnerStudents.partner.profile'];

        $isPaginated = $page !== null && $limit !== null;
        $users = $this->userService->listUsers($filters, $limit, $page, $keyword, $sortField, $sortOrder);

        $items = $isPaginated ? $users->items() : $users->all();

        // Bulk-fetch exam stats for all students in this page (single query, no N+1)
        $userIds       = collect($items)->pluck('id')->filter()->unique()->values()->toArray();
        $bulkExamStats = $this->studentExamRepository->getBulkExamStats($userIds);

        $statusOrder = ['ACTIVE' => 0, 'SUSPENDED' => 1, 'PENDING' => 2];

        $result = collect($items)->map(function ($user) use ($statusOrder, $bulkExamStats) {
            $data = (new UserResource($user))->toArray(request());
            unset($data['active_students_count'], $data['suspended_students_count']);

            // Active subscription first, fallback to latest
            $subscription = $user->subscriptions->firstWhere('status', 'active')
                ?? $user->subscriptions->sortByDesc('created_at')->first();

            $subscriptionData = null;
            if ($subscription) {
                $freeTrialEndDate       = $subscription->free_trial_end_date;
                $freeTrialDaysRemaining = null;
                if ($freeTrialEndDate && now()->lt($freeTrialEndDate)) {
                    $freeTrialDaysRemaining = (int) now()->startOfDay()->diffInDays($freeTrialEndDate->startOfDay());
                }
                $subscriptionData = [
                    'id'                        => $subscription->id,
                    'plan'                      => $subscription->plan,
                    'status'                    => $subscription->status,
                    'total_slot'                => $subscription->total_slot,
                    'start_date'                => $subscription->start_date,
                    'end_date'                  => $subscription->end_date,
                    'free_trial_end_date'       => $freeTrialEndDate,
                    'free_trial_days_remaining' => $freeTrialDaysRemaining,
                    'price'                     => $subscription->price,
                ];
            }

            // Pick best partner_student: ACTIVE > SUSPENDED > PENDING
            $partnerStudent = $user->enrolledPartnerStudents
                ->sortBy(fn ($ps) => $statusOrder[$ps->status->value] ?? 99)
                ->first();

            $partnerStudentData = null;
            if ($partnerStudent) {
                $partnerStudentData = [
                    'id'                    => $partnerStudent->id,
                    'status'                => $partnerStudent->status,
                    'invitation_expires_at' => $partnerStudent->invitation_expires_at,
                    'created_at'            => $partnerStudent->created_at,
                    'partner'               => $partnerStudent->partner ? [
                        'id'      => $partnerStudent->partner->id,
                        'email'   => $partnerStudent->partner->email,
                        'profile' => $partnerStudent->partner->profile ? [
                            'partner_name'  => $partnerStudent->partner->profile->partner_name,
                            'logo_url'      => $partnerStudent->partner->profile->logo_url,
                            'contact_name'  => $partnerStudent->partner->profile->contact_name,
                            'contact_email' => $partnerStudent->partner->profile->contact_email,
                        ] : null,
                    ] : null,
                ];
            }

            $examStats = $bulkExamStats[$user->id] ?? null;

            $data['student_info'] = [
                'subscription'    => $subscriptionData,
                'partner_student' => $partnerStudentData,
                'exam_stats'      => [
                    'total_exams_taken'    => $examStats['total_exams_taken']    ?? 0,
                    'passed_count'         => $examStats['passed_count']         ?? 0,
                    'success_rate_percent' => $examStats['success_rate_percent'] ?? 0,
                    'last_exam_taken_date' => $examStats['last_exam_taken_date'] ?? null,
                ],
            ];

            return $data;
        })->values()->toArray();

        if ($isPaginated) {
            return response()->json([
                'type'        => 'SUCCESS',
                'code_status' => 200,
                'result'      => $result,
                'pagination'  => [
                    'page'       => $users->currentPage(),
                    'limit'      => $users->perPage(),
                    'total'      => $users->total(),
                    'totalPages' => $users->lastPage(),
                    'hasMore'    => $users->hasMorePages(),
                ],
            ]);
        }

        return response()->json([
            'type'        => 'SUCCESS',
            'code_status' => 200,
            'result'      => $result,
        ]);
    }

    /**
     * Export Student List to PDF.
     *
     * @group Admin Dashboard
     *
     * Generates a downloadable PDF containing the student list with the same filtering,
     * searching and sorting capabilities as the index endpoint.
     *
     * @queryParam is_enable boolean optional Filter by enabled status. Example: true
     * @queryParam email_verified boolean optional Filter by email verification status. Example: true
     * @queryParam partner_id string optional Filter students enrolled under a specific partner (UUID). Example: 550e8400-e29b-41d4-a716-446655440000
     * @queryParam partner_student_status string optional Filter by partner enrollment status (PENDING, ACTIVE, SUSPENDED). Example: ACTIVE
     * @queryParam keyword string optional Search by email, first name, or last name. Example: john
     * @queryParam sortField string optional Field to sort by (email, first_name, last_name, created_at, is_enable). Example: created_at
     * @queryParam sortOrder string optional Sort order: asc or desc. Example: desc
     *
     * @param Request $request
     */
    public function exportPdf(Request $request)
    {
        $request->validate([
            'is_enable'              => 'boolean',
            'email_verified'         => 'boolean',
            'partner_id'             => 'string|uuid',
            'partner_student_status' => 'string|in:PENDING,ACTIVE,SUSPENDED',
            'keyword'                => 'string|max:255',
            'sortField'              => 'string|in:email,first_name,last_name,created_at,is_enable',
            'sortOrder'              => 'string|in:asc,desc',
            'created_at_from'        => 'date',
            'created_at_to'          => 'date|after_or_equal:created_at_from',
        ]);

        $keyword   = $request->input('keyword');
        $sortField = $request->input('sortField');
        $sortOrder = $request->input('sortOrder', 'desc');

        $filters = ['role' => 'student'];

        if ($request->has('is_enable')) {
            $filters['is_enable'] = $request->boolean('is_enable');
        }
        if ($request->has('email_verified')) {
            $filters['email_verified'] = $request->boolean('email_verified');
        }
        if ($request->has('partner_id')) {
            $filters['partner_id'] = $request->input('partner_id');
        }
        if ($request->has('partner_student_status')) {
            $filters['partner_student_status'] = $request->input('partner_student_status');
        }
        if ($request->has('created_at_from')) {
            $filters['created_at_from'] = $request->input('created_at_from');
        }
        if ($request->has('created_at_to')) {
            $filters['created_at_to'] = $request->input('created_at_to');
        }

        $filters['with'] = ['subscriptions.plan', 'enrolledPartnerStudents.partner.profile'];

        // Fetch all matching students (no pagination for PDF)
        $users = $this->userService->listUsers($filters, null, null, $keyword, $sortField, $sortOrder);
        $items = $users instanceof \Illuminate\Contracts\Pagination\LengthAwarePaginator ? $users->items() : $users->all();

        // Bulk-fetch exam stats
        $userIds       = collect($items)->pluck('id')->filter()->unique()->values()->toArray();
        $bulkExamStats = $this->studentExamRepository->getBulkExamStats($userIds);

        $statusOrder = ['ACTIVE' => 0, 'SUSPENDED' => 1, 'PENDING' => 2];

        $students = collect($items)->map(function ($user) use ($statusOrder, $bulkExamStats) {
            $data = (new UserResource($user))->toArray(request());
            unset($data['active_students_count'], $data['suspended_students_count']);

            // Active subscription first, fallback to latest
            $subscription = $user->subscriptions->firstWhere('status', 'active')
                ?? $user->subscriptions->sortByDesc('created_at')->first();

            $subscriptionData = null;
            if ($subscription) {
                $freeTrialEndDate       = $subscription->free_trial_end_date;
                $freeTrialDaysRemaining = null;
                if ($freeTrialEndDate && now()->lt($freeTrialEndDate)) {
                    $freeTrialDaysRemaining = (int) now()->startOfDay()->diffInDays($freeTrialEndDate->startOfDay());
                }
                $subscriptionData = [
                    'id'                        => $subscription->id,
                    'plan'                      => $subscription->plan,
                    'status'                    => $subscription->status,
                    'total_slot'                => $subscription->total_slot,
                    'start_date'                => $subscription->start_date,
                    'end_date'                  => $subscription->end_date,
                    'free_trial_end_date'       => $freeTrialEndDate,
                    'free_trial_days_remaining' => $freeTrialDaysRemaining,
                    'price'                     => $subscription->price,
                ];
            }

            // Pick best partner_student: ACTIVE > SUSPENDED > PENDING
            $partnerStudent = $user->enrolledPartnerStudents
                ->sortBy(fn ($ps) => $statusOrder[$ps->status->value] ?? 99)
                ->first();

            $partnerStudentData = null;
            if ($partnerStudent) {
                $partnerStudentData = [
                    'id'     => $partnerStudent->id,
                    'status' => $partnerStudent->status,
                    'partner' => $partnerStudent->partner ? [
                        'id'      => $partnerStudent->partner->id,
                        'email'   => $partnerStudent->partner->email,
                        'profile' => $partnerStudent->partner->profile ? [
                            'partner_name' => $partnerStudent->partner->profile->partner_name,
                        ] : null,
                    ] : null,
                ];
            }

            $examStats = $bulkExamStats[$user->id] ?? null;

            $data['student_info'] = [
                'subscription'    => $subscriptionData,
                'partner_student' => $partnerStudentData,
                'exam_stats'      => [
                    'total_exams_taken'    => $examStats['total_exams_taken']    ?? 0,
                    'passed_count'         => $examStats['passed_count']         ?? 0,
                    'success_rate_percent' => $examStats['success_rate_percent'] ?? 0,
                    'last_exam_taken_date' => $examStats['last_exam_taken_date'] ?? null,
                ],
            ];

            return $data;
        })->values()->toArray();

        $displayFilters = [];
        if ($keyword) {
            $displayFilters['keyword'] = $keyword;
        }

        $safeFilename = $this->pdfExportService->generateAndSave(
            'pdf.student-list',
            [
                'students' => $students,
                'filters'  => $displayFilters,
            ],
            'studentenlijst.pdf',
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
     * Show Student at Admin.
     *
     * @group Admin Dashboard
     *
     * Get details of a specific student user including profile, subscription information,
     * and partner_student relationship with partner details (if enrolled under a partner).
     * Requires authentication.
     *
     * @urlParam id string required The UUID of the student user. Example: 550e8400-e29b-41d4-a716-446655440000
     *
     * @param string $id
     */
    public function show(string $id)
    {
        $user = $this->userService->findById($id);

        if (!$user || !$user->hasRole('student')) {
            return response()->json([
                'type'        => 'ERROR',
                'code_status' => 404,
                'message'     => __('messages.user.not_found'),
            ], 404);
        }

        // Subscription: active first, fallback to latest
        $subscription = $this->subscriptionRepository->findActiveByUserId($id);
        if (!$subscription) {
            $subscription = $user->subscriptions()->with('plan')->orderBy('created_at', 'desc')->first();
        }

        $subscriptionData = null;
        if ($subscription) {
            $freeTrialEndDate       = $subscription->free_trial_end_date;
            $freeTrialDaysRemaining = null;
            if ($freeTrialEndDate && now()->lt($freeTrialEndDate)) {
                $freeTrialDaysRemaining = (int) now()->startOfDay()->diffInDays($freeTrialEndDate->startOfDay());
            }

            $subscriptionData = [
                'id'                        => $subscription->id,
                'plan_id'                   => $subscription->plan_id,
                'plan'                      => $subscription->plan,
                'status'                    => $subscription->status,
                'total_slot'                => $subscription->total_slot,
                'slot_custom'               => $subscription->slot_custom,
                'start_date'                => $subscription->start_date,
                'end_date'                  => $subscription->end_date,
                'free_trial_end_date'       => $freeTrialEndDate,
                'free_trial_days_remaining' => $freeTrialDaysRemaining,
                'price'                     => $subscription->price,
            ];
        }

        // Partner student: prefer ACTIVE, then SUSPENDED, then PENDING
        $partnerStudent = $user->enrolledPartnerStudents()
            ->with(['partner.profile'])
            ->where('status', 'ACTIVE')
            ->first();

        if (!$partnerStudent) {
            $partnerStudent = $user->enrolledPartnerStudents()
                ->with(['partner.profile'])
                ->whereIn('status', ['SUSPENDED', 'PENDING'])
                ->orderByRaw("FIELD(status, 'SUSPENDED', 'PENDING')")
                ->first();
        }

        $partnerStudentData = null;
        if ($partnerStudent) {
            $partnerStudentData = [
                'id'                    => $partnerStudent->id,
                'status'                => $partnerStudent->status,
                'invitation_expires_at' => $partnerStudent->invitation_expires_at,
                'created_at'            => $partnerStudent->created_at,
                'partner'               => $partnerStudent->partner ? [
                    'id'      => $partnerStudent->partner->id,
                    'email'   => $partnerStudent->partner->email,
                    'profile' => $partnerStudent->partner->profile ? [
                        'partner_name'  => $partnerStudent->partner->profile->partner_name,
                        'logo_url'      => $partnerStudent->partner->profile->logo_url,
                        'contact_name'  => $partnerStudent->partner->profile->contact_name,
                        'contact_email' => $partnerStudent->partner->profile->contact_email,
                        'contact_phone' => $partnerStudent->partner->profile->contact_phone,
                        'city'          => $partnerStudent->partner->profile->city,
                        'country'       => $partnerStudent->partner->profile->country,
                    ] : null,
                ] : null,
            ];
        }

        $result = (new UserResource($user))->toArray(request());
        $result['student_info'] = [
            'subscription'    => $subscriptionData,
            'partner_student' => $partnerStudentData,
        ];

        return response()->json([
            'type'        => 'SUCCESS',
            'code_status' => 200,
            'result'      => $result,
        ]);
    }
}
