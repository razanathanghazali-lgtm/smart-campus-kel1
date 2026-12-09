<?php

namespace App\Enums;

enum AcademicStatus: string
{
    case Active = 'active';
    case Leave = 'leave';
    case Graduated = 'graduated';

    public function label(): string
    {
        return match ($this) {
            self::Active => 'Aktif',
            self::Leave => 'Cuti',
            self::Graduated => 'Lulus',
        };
    }
}
