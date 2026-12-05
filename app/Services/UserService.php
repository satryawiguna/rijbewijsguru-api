<?php

namespace App\Services;

use App\Models\Profile;
use App\Models\User;
use App\Repositories\Contracts\IUserRepository;
use App\Repositories\Contracts\IStudentExamRepository;
use App\Services\Contracts\IUserService;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;

class UserService implements IUserService
{
    protected IUserRepository $userRepository;
    protected IStudentExamRepository $studentExamRepository;

    public function __construct(
        IUserRepository $userRepository,
        IStudentExamRepository $studentExamRepository
    ) {
        $this->userRepository = $userRepository;
        $this->studentExamRepository = $studentExamRepository;
    }

    public function me()
    {
        return auth()->user();
    }

    /**
     * Register a demo student (no subscription created).
     * Demo users can only start the first exam (sequence 1).
     *
     * @param array $data  Must contain: email, first_name, last_name
     * @return array
     */
    public function registerDemo(array $data): array
    {
        $user = $this->userRepository->create([
            'email'             => $data['email'],
            'password'          => null,
            'is_enable'         => true,
            'email_verified_at' => now(),
        ]);

        $user->assignRole('student');

        Profile::create([
            'user_id'    => $user->id,
            'first_name' => $data['first_name'],
            'last_name'  => $data['last_name'],
        ]);

        $user->load('profile');

        $token = $user->createToken('api-token')->plainTextToken;

        return [
            'id'                => $user->id,
            'email'             => $user->email,
            'profile'           => $user->profile,
            'email_verified_at' => $user->email_verified_at,
            'roles'             => $user->getRoleNames(),
            'permissions'       => $user->getAllPermissions()->pluck('name'),
            'access_token'      => $token,
        ];
    }

    /**
     * Get user info with additional information like next exam
     *
     * @return array
     */
    public function getMeWithInfo(): array
    {
        $user = auth()->user();
        
        $data = [
            'id' => $user->id,
            'email' => $user->email,
            'profile' => $user->profile,
            'roles' => $user->getRoleNames(),
            'permissions' => $user->getAllPermissions()->pluck('name')
        ];

        // Get subscription (prioritize active, fallback to latest)
        $subscription = $user->subscriptions()
            ->where('status', 'active')
            ->with('plan')
            ->orderBy('created_at', 'desc')
            ->first();

        if (!$subscription) {
            $subscription = $user->subscriptions()
                ->with('plan')
                ->orderBy('created_at', 'desc')
                ->first();
        }

        // Format subscription data without Stripe fields
        $subscriptionData = null;
        if ($subscription) {
            $freeTrialEndDate = $subscription->free_trial_end_date;
            $freeTrialDaysRemaining = null;
            if ($freeTrialEndDate && now()->lt($freeTrialEndDate)) {
                $freeTrialDaysRemaining = (int) now()->startOfDay()->diffInDays($freeTrialEndDate->startOfDay());
            }

            $subscriptionData = [
                'id' => $subscription->id,
                'user_id' => $subscription->user_id,
                'plan_id' => $subscription->plan_id,
                'slot_custom' => $subscription->slot_custom,
                'total_slot' => $subscription->total_slot,
                'start_date' => $subscription->start_date,
                'end_date' => $subscription->end_date,
                'free_trial_end_date' => $freeTrialEndDate,
                'free_trial_days_remaining' => $freeTrialDaysRemaining,
                'price' => $subscription->price,
                'status' => $subscription->status,
                'created_at' => $subscription->created_at,
                'updated_at' => $subscription->updated_at,
                'plan' => $subscription->plan,
            ];
        }

        // Get partner_student information if user is a student
        $partnerStudentData = null;
        if ($user->hasRole('student')) {
            // First try to get ACTIVE partner_student
            $partnerStudent = $user->enrolledPartnerStudents()
                ->with(['partner.profile'])
                ->where('status', 'ACTIVE')
                ->first();

            // If no ACTIVE found, get SUSPENDED one
            if (!$partnerStudent) {
                $partnerStudent = $user->enrolledPartnerStudents()
                    ->with(['partner.profile'])
                    ->where('status', 'SUSPENDED')
                    ->first();
            }

            if ($partnerStudent) {
                $partnerStudentData = [
                    'id' => $partnerStudent->id,
                    'status' => $partnerStudent->status->value,
                    'partner' => [
                        'partner_name' => $partnerStudent->partner->profile->partner_name ?? null,
                        'logo_url' => $partnerStudent->partner->profile->logo_url ?? null,
                    ]
                ];
            }
        }

        // Get next available exam.
        // For demo users (no subscription, no active partner_student): sequence-1 exam is shown
        // if it has not been completed yet, exactly as it would for any other student.
        $nextExam = $this->studentExamRepository->getNextAvailableExam($user->id);

        $data['other_info'] = [
            'subscription' => $subscriptionData,
            'partner_student' => $partnerStudentData,
            'next_exam' => $nextExam
        ];

        return $data;
    }

    /**
     * List users with optional filters, search, sorting and pagination.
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
    public function listUsers(
        array $filters = [], 
        ?int $perPage = null, 
        ?int $page = null, 
        ?string $keyword = null,
        ?string $sortField = null,
        string $sortOrder = 'asc'
    ): LengthAwarePaginator|Collection
    {
        return $this->userRepository->listUsers($filters, $perPage, $page, $keyword, $sortField, $sortOrder);
    }

    public function findById(string $id): ?User
    {
        return $this->userRepository->findById($id);
    }

    public function createUser(array $data): ?User
    {
        // Separate profile data from user data
        $profileData = $data['profile'] ?? [];
        unset($data['profile']);
        
        // Extract role if provided
        $role = $data['role'] ?? null;
        unset($data['role']);

        // Hash password
        if (isset($data['password'])) {
            $data['password'] = bcrypt($data['password']);
        }

        // Set default values
        $data['is_enable'] = $data['is_enable'] ?? true;

        // Create user
        $user = $this->userRepository->create($data);

        if (!$user) {
            return null;
        }

        // Create profile if profile data is provided
        if (!empty($profileData)) {
            $user->profile()->create($profileData);
        } else {
            // Create empty profile
            $user->profile()->create([]);
        }

        // Assign role if provided
        if ($role) {
            $user->assignRole($role);
        }

        // Reload relationships
        return $user->load(['profile', 'roles']);
    }

    public function updateUser(string $id, array $data): ?User
    {
        $user = $this->userRepository->findById($id);
        
        if (!$user) {
            return null;
        }

        // Separate profile data from user data
        $profileData = $data['profile'] ?? [];
        unset($data['profile']);
        
        // Extract role if provided
        $role = $data['role'] ?? null;
        unset($data['role']);

        // Update user data
        if (!empty($data)) {
            $user = $this->userRepository->update($id, $data);
        }

        // Update or create profile if profile data is provided
        if (!empty($profileData)) {
            if ($user->profile) {
                $user->profile()->update($profileData);
            } else {
                $user->profile()->create($profileData);
            }
        }

        // Update role if provided
        if ($role) {
            $user->syncRoles([$role]);
        }

        // Reload relationships
        return $user->fresh(['profile', 'roles']);
    }

    public function deleteUser(string $id): bool
    {
        return $this->userRepository->delete($id);
    }
}
