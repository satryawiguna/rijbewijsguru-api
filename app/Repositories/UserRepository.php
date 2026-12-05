<?php

namespace App\Repositories;

use App\Http\Requests\Common\ListRequest;
use App\Http\Requests\User\ChangePasswordRequest;
use App\Http\Requests\User\SignupRequest;
use App\Http\Requests\User\UpdateContactRequest;
use App\Http\Requests\User\UploadPictureContactRequest;
use App\Http\Requests\User\UserSearchAndPaginationRequest;
use App\Http\Requests\User\UserSearchRequest;
use App\Models\BaseModel;
use App\Models\Contact;
use App\Models\Permission;
use App\Models\Policy;
use App\Models\Role;
use App\Models\User;
use App\Repositories\Contracts\IUserRepository;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Hash;

class UserRepository implements IUserRepository
{
    public function create(array $data): User
    {
        return User::create($data);
    }

    public function findByEmail(string $email): ?User
    {
        return User::where('email', $email)->first();
    }

    public function findByPin(string $pin): ?User
    {
        return User::where('pin', $pin)->first();
    }

    public function findById(string $id): ?User
    {
        return User::with(['profile', 'roles'])->find($id);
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
        $query = User::query()->with(['profile', 'roles']);

        // Apply filters
        if (isset($filters['is_enable'])) {
            $query->where('is_enable', $filters['is_enable']);
        }

        if (isset($filters['email_verified'])) {
            if ($filters['email_verified']) {
                $query->whereNotNull('email_verified_at');
            } else {
                $query->whereNull('email_verified_at');
            }
        }

        // Apply role filter
        if (isset($filters['role'])) {
            $query->whereHas('roles', function ($q) use ($filters) {
                $q->where('name', $filters['role']);
            });
        }

        // Apply partner_id filter (students enrolled under a specific partner)
        if (isset($filters['partner_id'])) {
            $query->whereHas('enrolledPartnerStudents', function ($q) use ($filters) {
                $q->where('partner_id', $filters['partner_id']);
                if (isset($filters['partner_student_status'])) {
                    $q->where('status', $filters['partner_student_status']);
                }
            });
        } elseif (isset($filters['partner_student_status'])) {
            $query->whereHas('enrolledPartnerStudents', function ($q) use ($filters) {
                $q->where('status', $filters['partner_student_status']);
            });
        }

        // Eager load additional relations
        if (!empty($filters['with'])) {
            $query->with($filters['with']);
        }

        // Add active students count via withCount (used for partner listings)
        if (!empty($filters['with_active_students_count'])) {
            $query->withCount(['partnerStudents as active_students_count' => function ($q) {
                $q->where('status', \App\Enums\PartnerStudentStatus::ACTIVE->value);
            }]);
        }

        // Add suspended students count via withCount (used for partner listings)
        if (!empty($filters['with_suspended_students_count'])) {
            $query->withCount(['partnerStudents as suspended_students_count' => function ($q) {
                $q->where('status', \App\Enums\PartnerStudentStatus::SUSPENDED->value);
            }]);
        }

        // Add pending students count via withCount (used for partner listings)
        if (!empty($filters['with_pending_students_count'])) {
            $query->withCount(['partnerStudents as pending_students_count' => function ($q) {
                $q->where('status', \App\Enums\PartnerStudentStatus::PENDING->value);
            }]);
        }

        // Add total students count via withCount (used for partner listings)
        if (!empty($filters['with_total_students_count'])) {
            $query->withCount(['partnerStudents as total_students_count']);
        }

        // Apply created_at range filter
        if (!empty($filters['created_at_from'])) {
            $query->where('users.created_at', '>=', \Carbon\Carbon::parse($filters['created_at_from'])->startOfDay());
        }
        if (!empty($filters['created_at_to'])) {
            $query->where('users.created_at', '<=', \Carbon\Carbon::parse($filters['created_at_to'])->endOfDay());
        }

        // Apply search/keyword filter
        if ($keyword) {
            $query->where(function ($q) use ($keyword) {
                $q->where('email', 'like', "%{$keyword}%")
                  ->orWhereHas('profile', function ($profileQuery) use ($keyword) {
                      $profileQuery->where('first_name', 'like', "%{$keyword}%")
                                  ->orWhere('last_name', 'like', "%{$keyword}%")
                                  ->orWhere('partner_name', 'like', "%{$keyword}%")
                                  ->orWhere('contact_name', 'like', "%{$keyword}%")
                                  ->orWhere('contact_email', 'like', "%{$keyword}%");
                  });
            });
        }

        // Apply sorting
        if ($sortField) {
            if (in_array($sortField, ['email', 'is_enable', 'email_verified_at', 'last_login_at', 'created_at', 'updated_at'])) {
                $query->orderBy($sortField, $sortOrder);
            } elseif ($sortField === 'first_name' || $sortField === 'last_name') {
                $query->leftJoin('profiles', 'users.id', '=', 'profiles.user_id')
                      ->orderBy("profiles.{$sortField}", $sortOrder)
                      ->select('users.*');
            }
        } else {
            $query->orderBy('created_at', 'desc'); // default sorting
        }

        // Return paginated or all results based on parameters
        if ($perPage !== null && $page !== null) {
            return $query->paginate($perPage, ['*'], 'page', $page);
        }

        return $query->get();
    }

    public function update(string $id, array $data): ?User
    {
        $user = User::find($id);
        if (!$user) {
            return null;
        }

        $user->update($data);
        return $user->load(['profile', 'roles']);
    }

    public function delete(string $id): bool
    {
        $user = User::find($id);
        if (!$user) {
            return false;
        }

        return $user->delete();
    }
}
