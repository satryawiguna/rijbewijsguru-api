<?php

namespace App\Enums;

enum StudentProgressUpdatePeriod: string
{
    case NEVER = 'NEVER';
    case WEEKLY = 'WEEKLY';
    case MONTHLY = 'MONTHLY';

    /**
     * Get all period values as array
     *
     * @return array
     */
    public static function values(): array
    {
        return array_column(self::cases(), 'value');
    }
}
