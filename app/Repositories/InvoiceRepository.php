<?php

namespace App\Repositories;

use App\Models\Invoice;
use App\Repositories\Contracts\IInvoiceRepository;

class InvoiceRepository implements IInvoiceRepository
{
    public function create(array $data): Invoice
    {
        return Invoice::create($data);
    }

    public function findBySubscriptionId(string $subscriptionId): ?Invoice
    {
        return Invoice::where('subscription_id', $subscriptionId)->first();
    }

    public function findPaidBySubscriptionId(string $subscriptionId): ?Invoice
    {
        return Invoice::where('subscription_id', $subscriptionId)
            ->where('status', 'PAID')
            ->first();
    }

    public function findBySubscriptionIds(array $subscriptionIds)
    {
        return Invoice::whereIn('subscription_id', $subscriptionIds)->get();
    }

    public function findById(string $id): ?Invoice
    {
        return Invoice::find($id);
    }

    public function update(string $id, array $data): ?Invoice
    {
        $invoice = $this->findById($id);
        
        if ($invoice) {
            $invoice->update($data);
            return $invoice->fresh();
        }
        
        return null;
    }
}