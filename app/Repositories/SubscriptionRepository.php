<?php

namespace App\Repositories;

use App\Models\Subscription;
use App\Repositories\Contracts\ISubscriptionRepository;

class SubscriptionRepository implements ISubscriptionRepository
{
    public function create(array $data): Subscription
    {
        return Subscription::create($data);
    }

    public function findByUserId(string $userId)
    {
        return Subscription::where('user_id', $userId)->get();
    }

    public function findByUserIdWithFilters(string $userId, array $filters = [])
    {
        $query = Subscription::where('user_id', $userId);

        // Apply keyword filter (searches invoice number)
        if (isset($filters['keyword']) && !empty($filters['keyword'])) {
            $query->whereHas('invoices', function ($q) use ($filters) {
                $q->where('noi', 'like', "%{$filters['keyword']}%");
            });
        }

        return $query->get();
    }

    public function findActiveByUserId(string $userId): ?Subscription
    {
        return Subscription::with('plan')
            ->where('user_id', $userId)
            ->where('status', 'active')
            ->first();
    }

    public function findByUserAndPlan(string $userId, string $planId): ?Subscription
    {
        return Subscription::where('user_id', $userId)
            ->where('plan_id', $planId)
            ->first();
    }

    public function findById(string $id): ?Subscription
    {
        return Subscription::find($id);
    }

    public function update(string $id, array $data): ?Subscription
    {
        $subscription = Subscription::find($id);
        if ($subscription) {
            $subscription->update($data);
            return $subscription->fresh();
        }
        return null;
    }
}