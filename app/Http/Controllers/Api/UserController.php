<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\User\CreateUserRequest;
use App\Http\Requests\User\ListUsersRequest;
use App\Http\Requests\User\UpdateUserRequest;
use App\Http\Resources\UserResource;
use App\Services\Contracts\IUserService;
use Illuminate\Http\Request;

class UserController extends Controller
{
    protected IUserService $userService;

    public function __construct(IUserService $userService)
    {
        $this->userService = $userService;
    }

    /**
     * List Users.
     *
     * @group Users
     *
     * Get a list of users with optional filtering, searching, sorting and pagination capabilities.
     * When page and limit parameters are not provided, returns all results without pagination.
     * Requires authentication.
     *
     * @queryParam page integer optional The page number for pagination. When omitted, pagination is disabled. Example: 1
     * @queryParam limit integer optional Number of items per page (max 100). When omitted, pagination is disabled. Example: 15
     * @queryParam is_enable boolean optional Filter users by enabled status. Example: true
     * @queryParam email_verified boolean optional Filter users by email verification status. Example: true
     * @queryParam role string optional Filter users by role name. Example: admin
     * @queryParam keyword string optional Search keyword to filter users by email, first name, last name, partner name, contact name, or contact email. Example: john
     * @queryParam sortField string optional Field to sort by (e.g., email, first_name, last_name, created_at, is_enable). Example: email
     * @queryParam sortOrder string optional Sort order: asc or desc. Example: asc
     *
     * @param Request $request
     */
    public function index(ListUsersRequest $request)
    {

        // Extract parameters
        $page = $request->input('page');
        $limit = $request->input('limit');
        $keyword = $request->input('keyword');
        $sortField = $request->input('sortField');
        $sortOrder = $request->input('sortOrder', 'asc');

        // Build filters array
        $filters = [];
        if ($request->has('is_enable')) {
            $filters['is_enable'] = $request->boolean('is_enable');
        }
        if ($request->has('email_verified')) {
            $filters['email_verified'] = $request->boolean('email_verified');
        }
        if ($request->has('role')) {
            $filters['role'] = $request->input('role');
        }

        // Determine if pagination is requested
        $isPaginated = $page !== null && $limit !== null;

        $users = $this->userService->listUsers($filters, $limit, $page, $keyword, $sortField, $sortOrder);

        // Return different response format based on pagination mode
        if ($isPaginated) {
            return response()->json([
                'type' => 'SUCCESS',
                'code_status' => 200,
                'result' => UserResource::collection($users->items()),
                'pagination' => [
                    'page' => $users->currentPage(),
                    'limit' => $users->perPage(),
                    'total' => $users->total(),
                    'totalPages' => $users->lastPage(),
                    'hasMore' => $users->hasMorePages()
                ]
            ]);
        } else {
            return response()->json([
                'type' => 'SUCCESS',
                'code_status' => 200,
                'result' => UserResource::collection($users)
            ]);
        }
    }

    /**
     * Create User.
     *
     * @group Users
     *
     * Create a new user with optional profile data and role assignment.
     * Requires authentication.
     *
     * @bodyParam email string required The user's email address. Example: newuser@example.com
     * @bodyParam password string required The user's password (min 8 characters). Example: SecurePassword123
     * @bodyParam is_enable boolean optional Enable or disable the user. Defaults to true. Example: true
     * @bodyParam role string optional The role to assign to the user (e.g., admin, partner, student). Example: student
     * @bodyParam profile object optional The user's profile information.
     * @bodyParam profile.first_name string optional User's first name. Example: John
     * @bodyParam profile.last_name string optional User's last name. Example: Doe
     * @bodyParam profile.partner_name string optional Partner name (for partner role). Example: ABC Driving School
     * @bodyParam profile.birth_date date optional Birth date. Example: 1990-01-15
     * @bodyParam profile.exam_date date optional Exam date. Example: 2024-06-15
     * @bodyParam profile.kvk string optional KVK number. Example: 12345678
     * @bodyParam profile.address_one string optional Primary address. Example: Main Street 123
     * @bodyParam profile.address_two string optional Secondary address. Example: Apt 4B
     * @bodyParam profile.city string optional City. Example: Amsterdam
     * @bodyParam profile.country string optional Country. Example: Netherlands
     * @bodyParam profile.contact_name string optional Contact person name. Example: Jane Doe
     * @bodyParam profile.contact_email string optional Contact email. Example: contact@example.com
     * @bodyParam profile.contact_phone string optional Contact phone. Example: +31612345678
     * @bodyParam profile.mobile string optional Mobile number. Example: +31687654321
     * @bodyParam profile.locale string optional User's preferred locale. Example: nl
     * @bodyParam profile.student_progress_update_period string optional Progress update period (DAILY, WEEKLY, BIWEEKLY, MONTHLY). Example: WEEKLY
     *
     * @param CreateUserRequest $request
     */
    public function store(CreateUserRequest $request)
    {
        $validatedData = $request->validated();

        $user = $this->userService->createUser($validatedData);

        if (!$user) {
            return response()->json([
                'type' => 'ERROR',
                'code_status' => 500,
                'message' => __('messages.user.failed_to_create')
            ], 500);
        }

        return response()->json([
            'type' => 'SUCCESS',
            'code_status' => 201,
            'result' => new UserResource($user),
            'message' => __('messages.user.created')
        ], 201);
    }

    /**
     * Show User.
     *
     * @group Users
     *
     * Get details of a specific user including profile and roles.
     * Requires authentication.
     *
     * @urlParam id string required The UUID of the user. Example: 550e8400-e29b-41d4-a716-446655440000
     *
     * @param string $id
     */
    public function show(string $id)
    {
        $user = $this->userService->findById($id);

        if (!$user) {
            return response()->json([
                'type' => 'ERROR',
                'code_status' => 404,
                'message' => __('messages.user.not_found')
            ], 404);
        }

        return response()->json([
            'type' => 'SUCCESS',
            'code_status' => 200,
            'result' => new UserResource($user)
        ]);
    }

    /**
     * Update User.
     *
     * @group Users
     *
     * Update a user's information including profile data and role assignment.
     * Requires authentication.
     *
     * @urlParam id string required The UUID of the user. Example: 550e8400-e29b-41d4-a716-446655440000
     * @bodyParam email string optional The user's email address. Example: user@example.com
     * @bodyParam is_enable boolean optional Enable or disable the user. Example: true
     * @bodyParam role string optional The role to assign to the user (e.g., admin, partner, student). Example: student
     * @bodyParam profile object optional The user's profile information.
     * @bodyParam profile.first_name string optional User's first name. Example: John
     * @bodyParam profile.last_name string optional User's last name. Example: Doe
     * @bodyParam profile.partner_name string optional Partner name (for partner role). Example: ABC Driving School
     * @bodyParam profile.birth_date date optional Birth date. Example: 1990-01-15
     * @bodyParam profile.exam_date date optional Exam date. Example: 2024-06-15
     * @bodyParam profile.kvk string optional KVK number. Example: 12345678
     * @bodyParam profile.address_one string optional Primary address. Example: Main Street 123
     * @bodyParam profile.address_two string optional Secondary address. Example: Apt 4B
     * @bodyParam profile.city string optional City. Example: Amsterdam
     * @bodyParam profile.country string optional Country. Example: Netherlands
     * @bodyParam profile.contact_name string optional Contact person name. Example: Jane Doe
     * @bodyParam profile.contact_email string optional Contact email. Example: contact@example.com
     * @bodyParam profile.contact_phone string optional Contact phone. Example: +31612345678
     * @bodyParam profile.mobile string optional Mobile number. Example: +31687654321
     * @bodyParam profile.locale string optional User's preferred locale. Example: nl
     * @bodyParam profile.student_progress_update_period string optional Progress update period (DAILY, WEEKLY, BIWEEKLY, MONTHLY). Example: WEEKLY
     *
     * @param UpdateUserRequest $request
     * @param string $id
     */
    public function update(UpdateUserRequest $request, string $id)
    {
        $user = $this->userService->findById($id);

        if (!$user) {
            return response()->json([
                'type' => 'ERROR',
                'code_status' => 404,
                'message' => __('messages.user.not_found')
            ], 404);
        }

        // Get validated data from request
        $validatedData = $request->validated();

        $updatedUser = $this->userService->updateUser($id, $validatedData);

        if (!$updatedUser) {
            return response()->json([
                'type' => 'ERROR',
                'code_status' => 500,
                'message' => __('messages.user.failed_to_update')
            ], 500);
        }

        return response()->json([
            'type' => 'SUCCESS',
            'code_status' => 200,
            'result' => new UserResource($updatedUser),
            'message' => __('messages.user.updated')
        ]);
    }

    /**
     * Delete User.
     *
     * @group Users
     *
     * Soft delete a user.
     * Requires authentication.
     *
     * @urlParam id string required The UUID of the user. Example: 550e8400-e29b-41d4-a716-446655440000
     *
     * @param string $id
     */
    public function destroy(string $id)
    {
        $user = $this->userService->findById($id);

        if (!$user) {
            return response()->json([
                'type' => 'ERROR',
                'code_status' => 404,
                'message' => __('messages.user.not_found')
            ], 404);
        }

        // Prevent user from deleting themselves
        if (auth()->id() === $id) {
            return response()->json([
                'type' => 'ERROR',
                'code_status' => 403,
                'message' => __('messages.user.cannot_delete_own_account')
            ], 403);
        }

        $deleted = $this->userService->deleteUser($id);

        if (!$deleted) {
            return response()->json([
                'type' => 'ERROR',
                'code_status' => 500,
                'message' => __('messages.user.failed_to_delete')
            ], 500);
        }

        return response()->json([
            'type' => 'SUCCESS',
            'code_status' => 200,
            'message' => __('messages.user.deleted')
        ]);
    }
}
