<?php

namespace App\Services\Contracts;

interface IPartnerDashboardService
{
    /**
     * Get dashboard statistics for a partner.
     *
     * @param string $partnerId
     * @return array
     */
    public function getDashboardStatistics(string $partnerId): array;

    /**
     * Get partner history statistics.
     *
     * @param string $partnerId
     * @param string|null $period Filter by period: 'all_time', 'year', 'month'
     * @param int|null $year Specific year (e.g., 2024)
     * @return array
     */
    public function getPartnerHistory(string $partnerId, ?string $period = 'all_time', ?int $year = null): array;
}
