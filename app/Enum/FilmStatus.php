<?php

namespace App\Enum;

enum FilmStatus: string
{
    case PENDING = 'pending';
    case MODERATE = 'moderate';
    case READY = 'ready';

    /**
     * Return the status values accepted by storage and validation.
     *
     * @return list<string>
     */
    public static function values(): array
    {
        return array_map(fn (self $case): string => $case->value, self::cases());
    }
}
