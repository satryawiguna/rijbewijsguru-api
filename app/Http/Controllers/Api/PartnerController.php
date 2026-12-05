<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\PartnerStudentResource;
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
class PartnerController extends Controller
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
    }

    /**
     * List Partners at Admin.
     *
     * @group Admin Dashboard
     *
     * Get a list of partner users with optional filtering, searching, sorting and pagination.
     * When page and limit parameters are not provided, returns all results without pagination.
     * Requires authentication.
     *
     * @queryParam page integer optional The page number for pagination. When omitted, pagination is disabled. Example: 1
     * @queryParam limit integer optional Number of items per page (max 100). When omitted, pagination is disabled. Example: 15
     * @queryParam is_enable boolean optional Filter by enabled status. Example: true
     * @queryParam email_verified boolean optional Filter by email verification status. Example: true
     * @queryParam keyword string optional Search by email, partner name, contact name, first name, or last name. Example: ABC Driving
     * @queryParam sortField string optional Field to sort by (email, first_name, last_name, created_at, is_enable). Example: created_at
     * @queryParam sortOrder string optional Sort order: asc or desc. Example: desc
     *
     * @param Request $request
     */
    public function index(Request $request)
    {
        $request->validate([
            'page'              => 'integer|min:1',
            'limit'             => 'integer|min:1|max:100',
            'is_enable'         => 'boolean',
            'email_verified'    => 'boolean',
            'keyword'           => 'string|max:255',
            'sortField'         => 'string|in:email,first_name,last_name,created_at,is_enable',
            'sortOrder'         => 'string|in:asc,desc',
            'created_at_from'   => 'date',
            'created_at_to'     => 'date|after_or_equal:created_at_from',
        ]);

        $page      = $request->input('page');
        $limit     = $request->input('limit');
        $keyword   = $request->input('keyword');
        $sortField = $request->input('sortField');
        $sortOrder = $request->input('sortOrder', 'desc');

        $filters = ['role' => 'partner', 'with_active_students_count' => true, 'with_suspended_students_count' => true, 'with_pending_students_count' => true, 'with_total_students_count' => true];

        if ($request->has('is_enable')) {
            $filters['is_enable'] = $request->boolean('is_enable');
        }
        if ($request->has('email_verified')) {
            $filters['email_verified'] = $request->boolean('email_verified');
        }
        if ($request->has('created_at_from')) {
            $filters['created_at_from'] = $request->input('created_at_from');
        }
        if ($request->has('created_at_to')) {
            $filters['created_at_to'] = $request->input('created_at_to');
        }

        $isPaginated = $page !== null && $limit !== null;
        $users = $this->userService->listUsers($filters, $limit, $page, $keyword, $sortField, $sortOrder);

        if ($isPaginated) {
            return response()->json([
                'type'        => 'SUCCESS',
                'code_status' => 200,
                'result'      => UserResource::collection($users->items()),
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
            'result'      => UserResource::collection($users),
        ]);
    }

    /**
     * Export Partner List to PDF.
     *
     * @group Admin Dashboard
     *
     * Generates a downloadable PDF containing the partner list with the same filtering,
     * searching and sorting capabilities as the index endpoint.
     *
     * @queryParam is_enable boolean optional Filter by enabled status. Example: true
     * @queryParam email_verified boolean optional Filter by email verification status. Example: true
     * @queryParam keyword string optional Search by email, partner name, contact name, first name, or last name. Example: ABC Driving
     * @queryParam sortField string optional Field to sort by (email, first_name, last_name, created_at, is_enable). Example: created_at
     * @queryParam sortOrder string optional Sort order: asc or desc. Example: desc
     *
     * @param Request $request
     */
    public function exportPdf(Request $request)
    {
        $request->validate([
            'is_enable'       => 'boolean',
            'email_verified'  => 'boolean',
            'keyword'         => 'string|max:255',
            'sortField'       => 'string|in:email,first_name,last_name,created_at,is_enable',
            'sortOrder'       => 'string|in:asc,desc',
            'created_at_from' => 'date',
            'created_at_to'   => 'date|after_or_equal:created_at_from',
        ]);

        $keyword   = $request->input('keyword');
        $sortField = $request->input('sortField');
        $sortOrder = $request->input('sortOrder', 'desc');

        $filters = [
            'role' => 'partner',
            'with_active_students_count'   => true,
            'with_suspended_students_count' => true,
            'with_pending_students_count'   => true,
            'with_total_students_count'     => true,
        ];

        if ($request->has('is_enable')) {
            $filters['is_enable'] = $request->boolean('is_enable');
        }
        if ($request->has('email_verified')) {
            $filters['email_verified'] = $request->boolean('email_verified');
        }
        if ($request->has('created_at_from')) {
            $filters['created_at_from'] = $request->input('created_at_from');
        }
        if ($request->has('created_at_to')) {
            $filters['created_at_to'] = $request->input('created_at_to');
        }

        // Fetch all matching partners (no pagination for PDF)
        $users = $this->userService->listUsers($filters, null, null, $keyword, $sortField, $sortOrder);
        $items = $users instanceof \Illuminate\Contracts\Pagination\LengthAwarePaginator ? $users->items() : $users->all();

        $partners = collect($items)->map(function ($user) {
            $data = (new UserResource($user))->toArray(request());

            // Subscription: active first, fallback to latest
            $subscription = $user->subscriptions->firstWhere('status', 'active')
                ?? $user->subscriptions->sortByDesc('created_at')->first();

            $subscriptionData = null;
            if ($subscription) {
                $subscriptionData = [
                    'id'     => $subscription->id,
                    'plan'   => $subscription->plan,
                    'status' => $subscription->status,
                    'total_slot' => $subscription->total_slot,
                    'start_date' => $subscription->start_date,
                    'end_date'   => $subscription->end_date,
                    'price'      => $subscription->price,
                ];
            }

            $data['partner_info'] = [
                'subscription'              => $subscriptionData,
                'active_students_count'     => $user->active_students_count ?? 0,
                'suspended_students_count'  => $user->suspended_students_count ?? 0,
                'pending_students_count'    => $user->pending_students_count ?? 0,
                'total_students_count'      => $user->total_students_count ?? 0,
            ];

            return $data;
        })->values()->toArray();

        $displayFilters = [];
        if ($keyword) {
            $displayFilters['keyword'] = $keyword;
        }

        $safeFilename = $this->pdfExportService->generateAndSave(
            'pdf.partner-list',
            [
                'partners' => $partners,
                'filters'  => $displayFilters,
            ],
            'partnerlijst.pdf',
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
     * Show Partner at Admin.
     *
     * @group Admin Dashboard
     *
     * Get details of a specific partner user including profile, active subscription, and slot usage statistics.
     * Requires authentication.
     *
     * @urlParam id string required The UUID of the partner user. Example: 550e8400-e29b-41d4-a716-446655440000
     *
     * @param string $id
     */
    public function show(string $id)
    {
        $user = $this->userService->findById($id);

        if (!$user || !$user->hasRole('partner')) {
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

        $activeStudentsCount = $this->partnerStudentRepository->countActiveStudents($id);
        $totalSlots          = $subscription?->total_slot ?? 0;
        $availableSlots      = max(0, $totalSlots - $activeStudentsCount);

        $result = (new UserResource($user))->toArray(request());
        $result['partner_info'] = [
            'subscription' => $subscription ? [
                'id'                  => $subscription->id,
                'plan'                => $subscription->plan,
                'status'              => $subscription->status,
                'total_slot'          => $subscription->total_slot,
                'slot_custom'         => $subscription->slot_custom,
                'active_students'     => $activeStudentsCount,
                'available_slots'     => $availableSlots,
                'start_date'          => $subscription->start_date,
                'end_date'            => $subscription->end_date,
                'free_trial_end_date' => $subscription->free_trial_end_date,
                'price'               => $subscription->price,
            ] : null,
        ];

        return response()->json([
            'type'        => 'SUCCESS',
            'code_status' => 200,
            'result'      => $result,
        ]);
    }

    /**
     * List Students Under Partner at Admin.
     *
     * @group Admin Dashboard
     *
     * Get a list of students enrolled under a specific partner, with optional filtering,
     * searching, sorting and pagination.
     * When page and limit parameters are not provided, returns all results without pagination.
     * Requires authentication.
     *
     * @urlParam id string required The UUID of the partner user. Example: 550e8400-e29b-41d4-a716-446655440000
     * @queryParam page integer optional The page number for pagination. When omitted, pagination is disabled. Example: 1
     * @queryParam limit integer optional Number of items per page (max 100). When omitted, pagination is disabled. Example: 15
     * @queryParam status string optional Filter by enrollment status (PENDING, ACTIVE, SUSPENDED). Example: ACTIVE
     * @queryParam keyword string optional Search by student email, first name, or last name. Example: john
     * @queryParam sortField string optional Field to sort by (status, created_at, updated_at, email, first_name, last_name). Example: created_at
     * @queryParam sortOrder string optional Sort order: asc or desc. Example: desc
     *
     * @param string $id
     * @param Request $request
     */
    public function students(string $id, Request $request)
    {
        $request->validate([
            'page'      => 'integer|min:1',
            'limit'     => 'integer|min:1|max:100',
            'status'    => 'string|in:PENDING,ACTIVE,SUSPENDED',
            'keyword'   => 'string|max:255',
            'sortField' => 'string|in:status,created_at,updated_at,email,first_name,last_name',
            'sortOrder' => 'string|in:asc,desc',
        ]);

        $partner = $this->userService->findById($id);
        if (!$partner || !$partner->hasRole('partner')) {
            return response()->json([
                'type'        => 'ERROR',
                'code_status' => 404,
                'message'     => __('messages.user.not_found'),
            ], 404);
        }

        $page      = $request->input('page');
        $limit     = $request->input('limit');
        $keyword   = $request->input('keyword');
        $sortField = $request->input('sortField');
        $sortOrder = $request->input('sortOrder', 'desc');

        $filters = [];
        if ($request->has('status')) {
            $filters['status'] = $request->input('status');
        }

        $isPaginated     = $page !== null && $limit !== null;
        $partnerStudents = $this->partnerStudentRepository->listPartnerStudents(
            $id, $filters, $limit, $page, $keyword, $sortField, $sortOrder
        );

        $items = $isPaginated ? $partnerStudents->items() : $partnerStudents->all();

        // Bulk-fetch exam stats for all students in this page (single query, no N+1)
        $studentIds    = collect($items)->pluck('student_id')->filter()->unique()->values()->toArray();
        $bulkExamStats = $this->studentExamRepository->getBulkExamStats($studentIds);

        foreach ($items as $partnerStudent) {
            $stats = $bulkExamStats[$partnerStudent->student_id] ?? null;
            $partnerStudent->statistics = $stats ? [
                'total_exams_taken'    => $stats['total_exams_taken'],
                'passed_count'         => $stats['passed_count'],
                'success_rate_percent' => $stats['success_rate_percent'],
                'last_exam_taken_date' => $stats['last_exam_taken_date'],
            ] : [
                'total_exams_taken'    => 0,
                'passed_count'         => 0,
                'success_rate_percent' => 0,
                'last_exam_taken_date' => null,
            ];
        }

        if ($isPaginated) {
            return response()->json([
                'type'        => 'SUCCESS',
                'code_status' => 200,
                'result'      => PartnerStudentResource::collection($items),
                'pagination'  => [
                    'page'       => $partnerStudents->currentPage(),
                    'limit'      => $partnerStudents->perPage(),
                    'total'      => $partnerStudents->total(),
                    'totalPages' => $partnerStudents->lastPage(),
                    'hasMore'    => $partnerStudents->hasMorePages(),
                ],
            ]);
        }

        return response()->json([
            'type'        => 'SUCCESS',
            'code_status' => 200,
            'result'      => PartnerStudentResource::collection($items),
        ]);
    }

    /**
     * Export Students Under Partner to PDF (Admin).
     *
     * @group Admin Dashboard
     *
     * Generates a downloadable PDF containing the students enrolled under a specific partner,
     * with the same filtering capabilities as the students endpoint.
     *
     * @urlParam id string required The UUID of the partner user. Example: 550e8400-e29b-41d4-a716-446655440000
     * @queryParam status string optional Filter by enrollment status (PENDING, ACTIVE, SUSPENDED). Example: ACTIVE
     * @queryParam keyword string optional Search by student email, first name, or last name. Example: john
     * @queryParam sortField string optional Field to sort by (status, created_at, updated_at, email, first_name, last_name). Example: created_at
     * @queryParam sortOrder string optional Sort order: asc or desc. Example: desc
     *
     * @param string $id
     * @param Request $request
     */
    public function exportStudentsPdf(string $id, Request $request)
    {
        $request->validate([
            'status'    => 'string|in:PENDING,ACTIVE,SUSPENDED',
            'keyword'   => 'string|max:255',
            'sortField' => 'string|in:status,created_at,updated_at,email,first_name,last_name',
            'sortOrder' => 'string|in:asc,desc',
        ]);

        $partner = $this->userService->findById($id);
        if (!$partner || !$partner->hasRole('partner')) {
            return response()->json([
                'type'        => 'ERROR',
                'code_status' => 404,
                'message'     => __('messages.user.not_found'),
            ], 404);
        }

        $keyword   = $request->input('keyword');
        $sortField = $request->input('sortField');
        $sortOrder = $request->input('sortOrder', 'desc');

        $filters = [];
        if ($request->has('status')) {
            $filters['status'] = $request->input('status');
        }

        // Fetch all (no pagination for PDF)
        $partnerStudents = $this->partnerStudentRepository->listPartnerStudents(
            $id, $filters, null, null, $keyword, $sortField, $sortOrder
        );

        $items = $partnerStudents instanceof \Illuminate\Contracts\Pagination\LengthAwarePaginator
            ? $partnerStudents->items()
            : $partnerStudents->all();

        // Bulk-fetch exam stats
        $studentIds    = collect($items)->pluck('student_id')->filter()->unique()->values()->toArray();
        $bulkExamStats = $this->studentExamRepository->getBulkExamStats($studentIds);

        $partnerName = $partner->profile?->partner_name
            ?? trim(($partner->profile?->first_name ?? '') . ' ' . ($partner->profile?->last_name ?? ''))
            ?? $partner->email;

        $students = collect($items)->map(function ($partnerStudent) use ($bulkExamStats) {
            $resource = new PartnerStudentResource($partnerStudent);
            $data = $resource->toArray(request());

            $stats = $bulkExamStats[$partnerStudent->student_id] ?? null;
            $data['statistics'] = $stats ? [
                'total_exams_taken'    => $stats['total_exams_taken'],
                'passed_count'         => $stats['passed_count'],
                'success_rate_percent' => $stats['success_rate_percent'],
                'last_exam_taken_date' => $stats['last_exam_taken_date'],
            ] : [
                'total_exams_taken'    => 0,
                'passed_count'         => 0,
                'success_rate_percent' => 0,
                'last_exam_taken_date' => null,
            ];

            return $data;
        })->values()->toArray();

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
            'studenten-van-' . \Illuminate\Support\Str::slug($partnerName) . '.pdf',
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
}
