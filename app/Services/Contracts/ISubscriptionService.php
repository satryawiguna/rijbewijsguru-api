<?php

namespace App\Services\Contracts;

use App\Http\Requests\B2BSubscribeWithoutPaymentRequest;
use App\Http\Requests\SubscribeRequest;
use App\Models\Subscription;

interface ISubscriptionService
{
    public function createSubscription(string $userId, string $planId): Subscription;
    public function getUserSubscriptions(string $userId);
    public function subscribe(SubscribeRequest $request): array;
    public function subscribePartnerWithoutPayment(B2BSubscribeWithoutPaymentRequest $request): array;
    public function activateSubscription(string $subscriptionId, $activationDate = null): ?Subscription;
}