<?php

namespace App\Services;

use App\Mail\CustomSubscriptionApprovedMail;
use App\Mail\CustomSubscriptionRejectedMail;
use App\Mail\CustomSubscriptionRequestReceivedMail;
use App\Mail\CustomSubscriptionRequestSubmittedMail;
use App\Models\CustomSubscriptionRequest;
use App\Models\Plan;
use App\Models\User;
use App\Repositories\Contracts\ICustomSubscriptionRequestRepository;
use App\Repositories\Contracts\IInvoiceRepository;
use App\Repositories\Contracts\IPlanRepository;
use App\Repositories\Contracts\IProfileRepository;
use App\Repositories\Contracts\ISubscriptionRepository;
use App\Repositories\Contracts\IUserRepository;
use App\Services\Contracts\ICustomSubscriptionRequestService;
use Illuminate\Auth\Events\Registered;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;

class CustomSubscriptionRequestService implements ICustomSubscriptionRequestService
{
    protected ICustomSubscriptionRequestRepository $_customRequestRepository;
    protected IUserRepository $_userRepository;
    protected IPlanRepository $_planRepository;
    protected ISubscriptionRepository $_subscriptionRepository;
    protected IProfileRepository $_profileRepository;
    protected IInvoiceRepository $_invoiceRepository;

    public function __construct(
        ICustomSubscriptionRequestRepository $customRequestRepository,
        IUserRepository $userRepository,
        IPlanRepository $planRepository,
        ISubscriptionRepository $subscriptionRepository,
        IProfileRepository $profileRepository,
        IInvoiceRepository $invoiceRepository
    ) {
        $this->_customRequestRepository = $customRequestRepository;
        $this->_userRepository = $userRepository;
        $this->_planRepository = $planRepository;
        $this->_subscriptionRepository = $subscriptionRepository;
        $this->_profileRepository = $profileRepository;
        $this->_invoiceRepository = $invoiceRepository;
    }

    public function submitRequest(array $data): array
    {
        return DB::transaction(function () use ($data) {
            // Create the custom subscription request
            $request = $this->_customRequestRepository->create([
                'id' => Str::uuid()->toString(),
                'email' => $data['email'],
                'partner_name' => $data['partner_name'],
                'kvk' => $data['kvk'],
                'requested_slots' => $data['requested_slots'],
                'notes' => $data['notes'] ?? null,
                'status' => 'pending',
            ]);

            // Check if user exists, if not create one
            $user = $this->_userRepository->findByEmail($data['email']);
            
            if (!$user) {
                $user = $this->createUser($data);
            }

            // Update request with user_id
            $this->_customRequestRepository->update($request->id, [
                'user_id' => $user->id,
            ]);

            // Create or update profile
            $this->createOrUpdateProfile($data, $user);

            // Send email to user confirming request submission
            try {
                Mail::to($user->email)->send(
                    new CustomSubscriptionRequestSubmittedMail(
                        $request->request_code,
                        $request->partner_name,
                        $request->requested_slots
                    )
                );
            } catch (\Exception $e) {
                Log::error('Failed to send custom subscription request submitted email', [
                    'request_id' => $request->id,
                    'error' => $e->getMessage()
                ]);
            }

            // Send email to admin notifying about the new request
            try {
                $adminEmail = config('mail.admin_email', 'admin@rijbewijsguru.nl');
                Mail::to($adminEmail)->send(
                    new CustomSubscriptionRequestReceivedMail(
                        $request->request_code,
                        $request->partner_name,
                        $request->kvk,
                        $request->email,
                        $request->requested_slots,
                        $request->notes
                    )
                );
            } catch (\Exception $e) {
                Log::error('Failed to send custom subscription request received email to admin', [
                    'request_id' => $request->id,
                    'error' => $e->getMessage()
                ]);
            }

            // Send verification email if user is not verified
            if (is_null($user->email_verified_at)) {
                event(new Registered($user));
            }

            // Reload request to get updated data
            $request = $this->_customRequestRepository->findById($request->id);

            return [
                'request_code' => $request->request_code,
                'email' => $request->email,
                'partner_name' => $request->partner_name,
                'kvk' => $request->kvk,
                'requested_slots' => $request->requested_slots,
                'status' => $request->status,
                'user_id' => $request->user_id,
                'created_at' => $request->created_at,
            ];
        });
    }

    public function listRequests(
        array $filters = [],
        ?int $perPage = null,
        ?int $page = null,
        ?string $keyword = null,
        ?string $sortField = null,
        string $sortOrder = 'desc'
    ) {
        return $this->_customRequestRepository->listRequests(
            $filters,
            $perPage,
            $page,
            $keyword,
            $sortField,
            $sortOrder
        );
    }

    public function approveRequest(string $requestId, int $approvedSlots, float $approvedPrice, string $approvedBy): array
    {
        return DB::transaction(function () use ($requestId, $approvedSlots, $approvedPrice, $approvedBy) {
            $request = $this->_customRequestRepository->findById($requestId);
            
            if (!$request) {
                throw new \InvalidArgumentException('Request not found');
            }

            if ($request->status !== 'pending') {
                throw new \InvalidArgumentException('Only pending requests can be approved');
            }

            // Create custom plan for this request
            $plan = $this->_planRepository->create([
                'id' => Str::uuid()->toString(),
                'name' => 'Custom B2B - ' . $request->partner_name,
                'type' => 'B2B',
                'package_type' => 'custom',
                'slot' => $approvedSlots,
                'duration' => '1 year', // Default duration, can be customized
                'base_price' => $approvedPrice,
                'description' => 'Custom B2B package for ' . $request->partner_name,
                'is_enable' => true,
                'is_built_in' => false,
            ]);

            // Create subscription with PENDING status
            $endDate = $this->calculateEndDate(now(), $plan->duration);
            $subscriptionId = Str::uuid()->toString();
            $subscription = $this->_subscriptionRepository->create([
                'id' => $subscriptionId,
                'user_id' => $request->user_id,
                'plan_id' => $plan->id,
                'total_slot' => $approvedSlots,
                'price' => $approvedPrice,
                'status' => 'PENDING',
                'start_date' => now(),
                'end_date' => $endDate,
            ]);

            // Create invoice for the subscription
            $invoice = $this->createInvoice($subscriptionId, $approvedPrice);

            // Update request with approval details
            $this->_customRequestRepository->update($requestId, [
                'status' => 'approved',
                'plan_id' => $plan->id,
                'subscription_id' => $subscription->id,
                'approved_slots' => $approvedSlots,
                'approved_price' => $approvedPrice,
                'approved_by' => $approvedBy,
                'approved_at' => now(),
            ]);

            // Send email to partner with billing page link
            try {
                $user = $this->_userRepository->findById($request->user_id);
                if ($user) {
                    Mail::to($user->email)->send(
                        new CustomSubscriptionApprovedMail(
                            $request->request_code,
                            $request->partner_name,
                            $approvedSlots,
                            $approvedPrice
                        )
                    );
                }
            } catch (\Exception $e) {
                Log::error('Failed to send custom subscription approved email', [
                    'request_id' => $requestId,
                    'error' => $e->getMessage()
                ]);
            }

            // Reload request to get updated data
            $request = $this->_customRequestRepository->findById($requestId);

            return [
                'request_code' => $request->request_code,
                'status' => $request->status,
                'plan_id' => $request->plan_id,
                'subscription_id' => $request->subscription_id,
                'invoice_id' => $invoice->id,
                'approved_slots' => $request->approved_slots,
                'approved_price' => $request->approved_price,
                'approved_at' => $request->approved_at,
            ];
        });
    }

    public function findByRequestCode(string $requestCode): ?CustomSubscriptionRequest
    {
        return $this->_customRequestRepository->findByRequestCode($requestCode);
    }

    public function rejectRequest(string $requestId, string $rejectionReason, string $rejectedBy): array
    {
        return DB::transaction(function () use ($requestId, $rejectionReason, $rejectedBy) {
            $request = $this->_customRequestRepository->findById($requestId);
            
            if (!$request) {
                throw new \InvalidArgumentException('Request not found');
            }

            if ($request->status !== 'pending') {
                throw new \InvalidArgumentException('Only pending requests can be rejected');
            }

            // Update request with rejection details
            $this->_customRequestRepository->update($requestId, [
                'status' => 'rejected',
                'rejection_reason' => $rejectionReason,
                'rejected_by' => $rejectedBy,
                'rejected_at' => now(),
            ]);

            // Send email to partner notifying about rejection
            try {
                $user = $this->_userRepository->findById($request->user_id);
                if ($user) {
                    Mail::to($user->email)->send(
                        new CustomSubscriptionRejectedMail(
                            $request->request_code,
                            $request->partner_name,
                            $rejectionReason
                        )
                    );
                }
            } catch (\Exception $e) {
                Log::error('Failed to send custom subscription rejected email', [
                    'request_id' => $requestId,
                    'error' => $e->getMessage()
                ]);
            }

            // Reload request to get updated data
            $request = $this->_customRequestRepository->findById($requestId);

            return [
                'request_code' => $request->request_code,
                'status' => $request->status,
                'rejection_reason' => $request->rejection_reason,
                'rejected_at' => $request->rejected_at,
            ];
        });
    }

    private function createUser(array $data): User
    {
        $userData = [
            'id' => Str::uuid()->toString(),
            'email' => $data['email'],
            'password' => Hash::make($data['password']),
            'is_enable' => true,
            'email_verified_at' => null,
        ];

        $user = $this->_userRepository->create($userData);
        
        // Assign partner role for B2B custom subscriptions
        $user->assignRole('partner');
        
        return $user;
    }

    private function createOrUpdateProfile(array $data, User $user): void
    {
        $profile = $this->_profileRepository->findByUserId($user->id);

        $profileData = [
            'user_id' => $user->id,
            'partner_name' => $data['partner_name'],
            'kvk' => $data['kvk'],
        ];

        if ($profile) {
            $this->_profileRepository->update($profile->id, $profileData);
        } else {
            $this->_profileRepository->create(array_merge($profileData, [
                'id' => Str::uuid()->toString(),
            ]));
        }
    }

    private function calculateEndDate($startDate, string $duration)
    {
        // Parse duration string (e.g., "1 year", "6 months")
        $parts = explode(' ', $duration);
        if (count($parts) === 2) {
            $value = (int)$parts[0];
            $unit = $parts[1];

            return match (strtolower($unit)) {
                'year', 'years' => $startDate->copy()->addYears($value),
                'month', 'months' => $startDate->copy()->addMonths($value),
                'week', 'weeks' => $startDate->copy()->addWeeks($value),
                'day', 'days' => $startDate->copy()->addDays($value),
                default => $startDate->copy()->addYear(),
            };
        }

        // Default to 1 year if duration format is not recognized
        return $startDate->copy()->addYear();
    }

    private function createInvoice(string $subscriptionId, float $approvedPrice)
    {
        $tax = 0;
        $amount = $approvedPrice;
        $amountWithTax = $amount + ($amount * $tax);

        return $this->_invoiceRepository->create([
            'id' => Str::uuid()->toString(),
            'subscription_id' => $subscriptionId,
            'noi' => 'INV-' . now()->format('Ymd') . '-' . strtoupper(Str::random(6)),
            'amount' => $amount,
            'tax' => $tax,
            'amount_w_tax' => $amountWithTax,
            'due_date' => now()->addDays(7),
            'status' => 'UNPAID',
        ]);
    }
}
