<?php

namespace App\Enums;

enum StudentExamStatus: string
{
    case LOCKED = 'LOCKED';
    case OPEN = 'OPEN';
    case ON_GOING = 'ON GOING';
    case PASSED = 'PASSED';
    case FAILED = 'FAILED';

    /**
     * Get all status values as array
     *
     * @return array
     */
    public static function values(): array
    {
        return array_column(self::cases(), 'value');
    }
}
