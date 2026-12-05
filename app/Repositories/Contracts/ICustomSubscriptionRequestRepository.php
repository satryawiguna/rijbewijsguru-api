<?php

namespace App\Repositories\Contracts;

use App\Models\CustomSubscriptionRequest;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;

interface ICustomSubscriptionRequestRepository
{
    public function create(array $data): CustomSubscriptionRequest;
    public function findById(string $id): ?CustomSubscriptionRequest;
    public function findByRequestCode(string $requestCode): ?CustomSubscriptionRequest;
    public function findByEmail(string $email);
    public function update(string $id, array $data): ?CustomSubscriptionRequest;
    public function listRequests(
        array $filters = [],
        ?int $perPage = null,
        ?int $page = null,
        ?string $keyword = null,
        ?string $sortField = null,
        string $sortOrder = 'desc'
    ): LengthAwarePaginator|Collection;
}
