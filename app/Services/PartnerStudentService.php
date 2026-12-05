<?php

namespace App\Services;

use App\Enums\PartnerStudentStatus;
use App\Mail\InviteStudentMail;
use App\Models\Profile;
use App\Models\User;
use App\Repositories\Contracts\IPartnerStudentRepository;
use App\Repositories\Contracts\ISubscriptionRepository;
use App\Services\Contracts\IPartnerStudentService;
use App\Services\Contracts\IStripeService;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;

class PartnerStudentService implements IPartnerStudentService
{
    protected IPartnerStudentRepository $partnerStudentRepository;
    protected ISubscriptionRepository $subscriptionRepository;
    protected IStripeService $stripeService;

    public function __construct(
        IPartnerStudentRepository $partnerStudentRepository,
        ISubscriptionRepository $subscriptionRepository,
        IStripeService $stripeService
    ) {
        $this->partnerStudentRepository = $partnerStudentRepository;
        $this->subscriptionRepository = $subscriptionRepository;
        $this->stripeService = $stripeService;
    }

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
        return $this->partnerStudentRepository->listPartnerStudents(
            $partnerId,
            $filters,
            $perPage,
            $page,
            $keyword,
            $sortField,
            $sortOrder
        );
    }

    /**
     * Invite a student to partner's account.
     *
     * @param string $partnerId
     * @param array $studentData
     * @param string $locale
     * @return array
     */
    public function inviteStudent(string $partnerId, array $studentData, string $locale): array
    {
        $email = $studentData['email'];
        $firstName = $studentData['first_name'];
        $lastName = $studentData['last_name'];

        // Check if user already exists
        $student = User::where('email', $email)->first();
        $isNewUser = false;

        if (!$student) {
            $isNewUser = true;
            
            // Create new user WITHOUT password (students use 2FA login)
            $student = User::create([
                'id' => (string) Str::uuid(),
                'email' => $email,
                'is_enable' => true,
            ]);

            // Assign student role
            $student->assignRole('student');

            // Create profile
            Profile::create([
                'id' => (string) Str::uuid(),
                'user_id' => $student->id,
                'first_name' => $firstName,
                'last_name' => $lastName,
            ]);

            // Reload relationships
            $student->load('profile');
        }

        // Check if partner-student relationship already exists
        $partnerStudent = $this->partnerStudentRepository->findByPartnerAndStudent($partnerId, $student->id);

        if ($partnerStudent) {
            // Check if already PENDING or ACTIVE
            if (in_array($partnerStudent->status->value, [PartnerStudentStatus::PENDING->value, PartnerStudentStatus::ACTIVE->value])) {
                return [
                    'success' => false,
                    'data' => null,
                    'error' => [
                        'code' => 409,
                        'message' => 'This student is already invited or active in your account.',
                    ],
                ];
            }

            // If SUSPENDED, reactivate by setting status to PENDING and set new expiration
            if ($partnerStudent->status->value === PartnerStudentStatus::SUSPENDED->value) {
                $this->partnerStudentRepository->update($partnerStudent->id, [
                    'status' => PartnerStudentStatus::PENDING->value,
                    'invitation_expires_at' => now()->addDays(30),
                ]);
                $partnerStudent->refresh();
            }
        } else {
            // Create new partner-student relationship with PENDING status
            // Set invitation to expire in 30 days
            $partnerStudent = $this->partnerStudentRepository->create([
                'id' => (string) Str::uuid(),
                'partner_id' => $partnerId,
                'student_id' => $student->id,
                'status' => PartnerStudentStatus::PENDING->value,
                'invitation_expires_at' => now()->addDays(30),
            ]);
        }

        // Update student profile if names are provided and user exists (for existing users)
        if (!$isNewUser && $student->profile) {
            $student->profile->update([
                'first_name' => $firstName,
                'last_name' => $lastName,
            ]);
        } elseif (!$isNewUser && !$student->profile) {
            // Create profile if it doesn't exist
            Profile::create([
                'id' => (string) Str::uuid(),
                'user_id' => $student->id,
                'first_name' => $firstName,
                'last_name' => $lastName,
            ]);
            $student->load('profile');
        }

        return [
            'success' => true,
            'data' => [
                'partner_student' => $partnerStudent,
                'student' => $student,
                'is_new_user' => $isNewUser,
            ],
            'error' => null,
        ];
    }

    /**
     * Validate invitation and check for expiration.
     *
     * @param string $invitationId
     * @param string $studentId
     * @return array
     */
    public function validateInvitation(string $invitationId, string | null $studentId): array
    {
        // Find the partner student invitation
        $partnerStudent = $this->partnerStudentRepository->findById($invitationId, ['partner.profile']);

        if (!$partnerStudent) {
            return [
                'valid' => false,
                'error' => [
                    'code' => 404,
                    'message' => 'Invitation not found.',
                ],
                'invitation' => null,
            ];
        }

        // Verify that the authenticated student is the recipient
        // if ($partnerStudent->student_id !== $studentId) {
        //     return [
        //         'valid' => false,
        //         'error' => [
        //             'code' => 403,
        //             'message' => 'This invitation is not for you.',
        //         ],
        //         'invitation' => null,
        //     ];
        // }

        // Check if invitation has expired
        if ($partnerStudent->invitation_expires_at && now()->isAfter($partnerStudent->invitation_expires_at)) {
            return [
                'valid' => false,
                'error' => [
                    'code' => 410,
                    'message' => 'This invitation has expired. Please contact the partner for a new invitation.',
                ],
                'invitation' => null,
            ];
        }

        // Check if already accepted
        if ($partnerStudent->status === PartnerStudentStatus::ACTIVE->value) {
            return [
                'valid' => false,
                'error' => [
                    'code' => 400,
                    'message' => 'This invitation has already been accepted.',
                ],
                'invitation' => null,
            ];
        }

        // Check if invitation is suspended
        if ($partnerStudent->status === PartnerStudentStatus::SUSPENDED->value) {
            return [
                'valid' => false,
                'error' => [
                    'code' => 400,
                    'message' => 'This invitation has been suspended by the partner.',
                ],
                'invitation' => null,
            ];
        }

        // Check if partner has available slots
        $subscription = $this->subscriptionRepository->findActiveByUserId($partnerStudent->partner_id);

        if (!$subscription) {
            return [
                'valid' => false,
                'error' => [
                    'code' => 400,
                    'message' => 'Partner does not have an active subscription. Please contact the partner.',
                ],
                'invitation' => null,
            ];
        }

        // Count active students for this partner
        $activeStudentsCount = $this->partnerStudentRepository->countActiveStudents($partnerStudent->partner_id);

        if ($activeStudentsCount >= $subscription->total_slot) {
            return [
                'valid' => false,
                'error' => [
                    'code' => 400,
                    'message' => 'No available slots. The partner has reached their student limit. Please contact the partner.',
                ],
                'invitation' => null,
            ];
        }

        return [
            'valid' => true,
            'error' => null,
            'invitation' => $partnerStudent,
        ];
    }

    /**
     * Accept a partner invitation.
     *
     * @param string $invitationId
     * @param string $studentId
     * @return array
     */
    public function acceptInvitation(string $invitationId, string | null $studentId): array
    {
        // Validate invitation
        $validation = $this->validateInvitation($invitationId, $studentId);
        
        if (!$validation['valid']) {
            return [
                'success' => false,
                'data' => null,
                'error' => $validation['error'],
            ];
        }

        $partnerStudent = $validation['invitation'];
        $canceledSubscription = false;

        // Check if student has an active B2C subscription and cancel it
        $activeSubscription = $this->subscriptionRepository->findActiveByUserId($studentId);

        if ($activeSubscription && $activeSubscription->stripe_subscription_id) {
            // Verify it's a B2C subscription (not B2B)
            if ($activeSubscription->plan && $activeSubscription->plan->type !== 'B2B') {
                // Cancel subscription on Stripe
                $canceled = $this->stripeService->cancelSubscription($activeSubscription->stripe_subscription_id);

                if ($canceled) {
                    $canceledSubscription = true;
                    
                    Log::info('Student B2C subscription canceled upon accepting partner invitation', [
                        'student_id' => $studentId,
                        'subscription_id' => $activeSubscription->id,
                        'partner_student_id' => $partnerStudent->id,
                        'partner_id' => $partnerStudent->partner_id,
                    ]);
                } else {
                    // If cancellation fails, log but continue (webhook will update status)
                    Log::warning('Failed to cancel student subscription on Stripe, but continuing with invitation acceptance', [
                        'student_id' => $studentId,
                        'subscription_id' => $activeSubscription->id,
                    ]);
                }
            }
        }

        // Update partner-student status to ACTIVE
        $this->partnerStudentRepository->update($invitationId, [
            'status' => PartnerStudentStatus::ACTIVE->value,
        ]);

        // Refresh the model to get updated data
        $partnerStudent->refresh();

        return [
            'success' => true,
            'data' => [
                'partner_student' => $partnerStudent,
                'canceled_subscription' => $canceledSubscription,
            ],
            'error' => null,
        ];
    }

    /**
     * Resend an invitation email and refresh its expiration date.
     *
     * @param string $invitationId
     * @param string $partnerId
     * @return array
     */
    public function resendInvitation(string $invitationId, string $partnerId): array
    {
        $partnerStudent = $this->partnerStudentRepository->findById($invitationId, ['student.profile', 'partner.profile']);

        if (!$partnerStudent) {
            return [
                'success' => false,
                'data' => null,
                'error' => [
                    'code' => 404,
                    'message' => 'Invitation not found.',
                ],
            ];
        }

        if ($partnerStudent->partner_id !== $partnerId) {
            return [
                'success' => false,
                'data' => null,
                'error' => [
                    'code' => 403,
                    'message' => 'You are not authorized to resend this invitation.',
                ],
            ];
        }

        if ($partnerStudent->status->value !== PartnerStudentStatus::PENDING->value) {
            return [
                'success' => false,
                'data' => null,
                'error' => [
                    'code' => 400,
                    'message' => 'Only pending invitations can be resent.',
                ],
            ];
        }

        // Refresh expiration to 30 days from now
        $this->partnerStudentRepository->update($invitationId, [
            'invitation_expires_at' => now()->addDays(30),
        ]);

        $partnerStudent->refresh();

        return [
            'success' => true,
            'data' => [
                'partner_student' => $partnerStudent,
            ],
            'error' => null,
        ];
    }
}
