<?php

namespace App\Enums;

enum AttendanceStatus: string
{
    case Present = 'present';
    case Absent = 'absent';
    case Late = 'late';
    case Excused = 'excused';

    public function label(): string
    {
        return match ($this) {
            self::Present => 'Present',
            self::Absent => 'Absent',
            self::Late => 'Late',
            self::Excused => 'Excused',
        };
    }

    public function badgeClasses(): string
    {
        return match ($this) {
            self::Present => 'bg-emerald-50 text-emerald-800 ring-emerald-600/20',
            self::Absent => 'bg-rose-50 text-rose-800 ring-rose-600/20',
            self::Late => 'bg-amber-50 text-amber-800 ring-amber-600/20',
            self::Excused => 'bg-sky-50 text-sky-800 ring-sky-600/20',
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
