<?php

namespace App\Repositories\Contracts;

use App\Models\Invoice;

interface IInvoiceRepository
{
    public function create(array $data): Invoice;
    public function findBySubscriptionId(string $subscriptionId): ?Invoice;
    public function findPaidBySubscriptionId(string $subscriptionId): ?Invoice;
    public function findBySubscriptionIds(array $subscriptionIds);
    public function findById(string $id): ?Invoice;
    public function update(string $id, array $data): ?Invoice;
}