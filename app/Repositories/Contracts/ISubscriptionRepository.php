<?php

namespace App\Repositories\Contracts;

use App\Models\Subscription;

interface ISubscriptionRepository
{
    public function create(array $data): Subscription;
    public function findByUserId(string $userId);
    public function findByUserIdWithFilters(string $userId, array $filters = []);
    public function findActiveByUserId(string $userId): ?Subscription;
    public function findByUserAndPlan(string $userId, string $planId): ?Subscription;
    public function findById(string $id): ?Subscription;
    public function update(string $id, array $data): ?Subscription;
}