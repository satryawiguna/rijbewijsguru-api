<?php

namespace App\Services\Contracts;

use App\Models\CustomSubscriptionRequest;

interface ICustomSubscriptionRequestService
{
    public function submitRequest(array $data): array;
    public function listRequests(array $filters = [], ?int $perPage = null, ?int $page = null, ?string $keyword = null, ?string $sortField = null, string $sortOrder = 'desc');
    public function approveRequest(string $requestId, int $approvedSlots, float $approvedPrice, string $approvedBy): array;
    public function rejectRequest(string $requestId, string $rejectionReason, string $rejectedBy): array;
    public function findByRequestCode(string $requestCode): ?CustomSubscriptionRequest;
}
