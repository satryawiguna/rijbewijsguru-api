<?php

namespace App\Repositories;

use App\Models\CustomSubscriptionRequest;
use App\Repositories\Contracts\ICustomSubscriptionRequestRepository;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;

class CustomSubscriptionRequestRepository implements ICustomSubscriptionRequestRepository
{
    public function create(array $data): CustomSubscriptionRequest
    {
        return CustomSubscriptionRequest::create($data);
    }

    public function findById(string $id): ?CustomSubscriptionRequest
    {
        return CustomSubscriptionRequest::with(['user.profile', 'plan', 'subscription', 'approver.profile'])->find($id);
    }

    public function findByRequestCode(string $requestCode): ?CustomSubscriptionRequest
    {
        return CustomSubscriptionRequest::with(['user.profile', 'plan', 'subscription'])
            ->where('request_code', $requestCode)
            ->first();
    }

    public function findByEmail(string $email)
    {
        return CustomSubscriptionRequest::where('email', $email)->get();
    }

    public function update(string $id, array $data): ?CustomSubscriptionRequest
    {
        $request = CustomSubscriptionRequest::find($id);
        if ($request) {
            $request->update($data);
            return $request->fresh(['user.profile', 'plan', 'subscription', 'approver.profile']);
        }
        return null;
    }

    public function listRequests(
        array $filters = [],
        ?int $perPage = null,
        ?int $page = null,
        ?string $keyword = null,
        ?string $sortField = null,
        string $sortOrder = 'desc'
    ): LengthAwarePaginator|Collection
    {
        $query = CustomSubscriptionRequest::with(['user.profile', 'plan', 'subscription', 'approver.profile']);

        // Apply filters
        if (isset($filters['status'])) {
            $query->where('status', $filters['status']);
        }

        // Apply search/keyword filter
        if ($keyword) {
            $query->where(function ($q) use ($keyword) {
                $q->where('request_code', 'like', "%{$keyword}%")
                  ->orWhere('email', 'like', "%{$keyword}%")
                  ->orWhere('partner_name', 'like', "%{$keyword}%")
                  ->orWhere('kvk', 'like', "%{$keyword}%");
            });
        }

        // Apply sorting
        $validSortFields = ['created_at', 'status', 'partner_name', 'requested_slots', 'approved_at'];
        if ($sortField && in_array($sortField, $validSortFields)) {
            $query->orderBy($sortField, $sortOrder);
        } else {
            $query->orderBy('created_at', $sortOrder);
        }

        // Apply pagination if requested
        if ($perPage !== null) {
            return $query->paginate($perPage, ['*'], 'page', $page ?? 1);
        }

        return $query->get();
    }
}
