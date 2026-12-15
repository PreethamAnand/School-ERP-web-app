<?php

namespace App\Enums;

enum UserRole: string
{
    case Teacher = 'teacher';
    case Principal = 'principal';

    public function label(): string
    {
        return match ($this) {
            self::Teacher => 'Teacher',
            self::Principal => 'Principal',
        };
    }

    /**
     * @return list<string>
     */
    public static function values(): array
    {
        return array_column(self::cases(), 'value');
    }
}
