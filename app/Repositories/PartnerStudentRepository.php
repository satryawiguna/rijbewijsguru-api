<?php

namespace App\Repositories;

use App\Models\PartnerStudent;
use App\Repositories\Contracts\IPartnerStudentRepository;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;

class PartnerStudentRepository implements IPartnerStudentRepository
{
    /**
     * List partner students with optional filters, search, sorting and pagination.
     *
     * @param string $partnerId
     * @param array $filters
     * @param int|null $perPage
     * @param int|null $page
     * @param string|null $keyword
     * @param string|null $sortField
     * @param string $sortOrder
     * @return LengthAwarePaginator|Collection
     */
    public function listPartnerStudents(
        string $partnerId,
        array $filters = [],
        ?int $perPage = null,
        ?int $page = null,
        ?string $keyword = null,
        ?string $sortField = null,
        string $sortOrder = 'asc'
    ): LengthAwarePaginator|Collection
    {
        $query = PartnerStudent::query()
            ->with(['student.profile'])
            ->where('partner_id', $partnerId);

        // Apply status filter
        if (isset($filters['status'])) {
            $query->where('status', $filters['status']);
        }

        // Apply search/keyword filter (search in student email, first name, last name)
        if ($keyword) {
            $query->whereHas('student', function ($q) use ($keyword) {
                $q->where('email', 'like', "%{$keyword}%")
                    ->orWhereHas('profile', function ($profileQuery) use ($keyword) {
                        $profileQuery->where('first_name', 'like', "%{$keyword}%")
                            ->orWhere('last_name', 'like', "%{$keyword}%");
                    });
            });
        }

        // Apply sorting
        if ($sortField) {
            // Handle sorting by student-related fields
            if (in_array($sortField, ['email', 'first_name', 'last_name'])) {
                if ($sortField === 'email') {
                    $query->join('users', 'partner_students.student_id', '=', 'users.id')
                        ->orderBy('users.email', $sortOrder)
                        ->select('partner_students.*');
                } else {
                    $query->join('users', 'partner_students.student_id', '=', 'users.id')
                        ->join('profiles', 'users.id', '=', 'profiles.user_id')
                        ->orderBy("profiles.{$sortField}", $sortOrder)
                        ->select('partner_students.*');
                }
            } else {
                $query->orderBy($sortField, $sortOrder);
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

    /**
     * Find a partner student by ID.
     *
     * @param string $id
     * @param array $with
     * @return PartnerStudent|null
     */
    public function findById(string $id, array $with = []): ?PartnerStudent
    {
        $query = PartnerStudent::query();
        
        if (!empty($with)) {
            $query->with($with);
        }
        
        return $query->find($id);
    }

    /**
     * Find a partner student relationship by partner and student IDs.
     *
     * @param string $partnerId
     * @param string $studentId
     * @return PartnerStudent|null
     */
    public function findByPartnerAndStudent(string $partnerId, string $studentId): ?PartnerStudent
    {
        return PartnerStudent::where('partner_id', $partnerId)
            ->where('student_id', $studentId)
            ->first();
    }

    /**
     * Create a new partner student relationship.
     *
     * @param array $data
     * @return PartnerStudent
     */
    public function create(array $data): PartnerStudent
    {
        return PartnerStudent::create($data);
    }

    /**
     * Update an existing partner student relationship.
     *
     * @param string $id
     * @param array $data
     * @return bool
     */
    public function update(string $id, array $data): bool
    {
        return PartnerStudent::where('id', $id)->update($data);
    }

    /**
     * Count active partner students for a partner.
     *
     * @param string $partnerId
     * @return int
     */
    public function countActiveStudents(string $partnerId): int
    {
        return PartnerStudent::where('partner_id', $partnerId)
            ->where('status', \App\Enums\PartnerStudentStatus::ACTIVE->value)
            ->count();
    }
}
