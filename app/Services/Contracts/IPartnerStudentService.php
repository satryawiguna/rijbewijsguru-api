<?php

namespace App\Services\Contracts;

use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;

interface IPartnerStudentService
{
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
    ): LengthAwarePaginator|Collection;

    /**
     * Invite a student to partner's account.
     *
     * @param string $partnerId
     * @param array $studentData ['email', 'first_name', 'last_name']
     * @param string $locale
     * @return array ['success' => bool, 'data' => array|null, 'error' => array|null]
     */
    public function inviteStudent(string $partnerId, array $studentData, string $locale): array;

    /**
     * Accept a partner invitation.
     *
     * @param string $invitationId
     * @param string $studentId
     * @return array ['success' => bool, 'data' => array|null, 'error' => array|null]
     */
    public function acceptInvitation(string $invitationId, string | null $studentId): array;

    /**
     * Validate invitation and check for expiration.
     *
     * @param string $invitationId
     * @param string $studentId
     * @return array ['valid' => bool, 'error' => array|null, 'invitation' => \App\Models\PartnerStudent|null]
     */
    public function validateInvitation(string $invitationId, string | null $studentId): array;

    /**
     * Resend an invitation email and refresh its expiration date.
     *
     * @param string $invitationId
     * @param string $partnerId
     * @return array ['success' => bool, 'data' => array|null, 'error' => array|null]
     */
    public function resendInvitation(string $invitationId, string $partnerId): array;
}
