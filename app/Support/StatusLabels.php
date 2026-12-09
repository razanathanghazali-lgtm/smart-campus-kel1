<?php

namespace App\Support;

use App\Enums\AcademicStatus;
use App\Enums\BookingStatus;
use App\Enums\ComplaintStatus;
use App\Enums\LetterStatus;

final class StatusLabels
{
    public static function letter(string $status): string
    {
        return LetterStatus::tryFrom($status)?->label() ?? $status;
    }

    public static function booking(string $status): string
    {
        return BookingStatus::tryFrom($status)?->label() ?? $status;
    }

    public static function complaint(string $status): string
    {
        return ComplaintStatus::tryFrom($status)?->label() ?? $status;
    }

    public static function academic(?string $status): string
    {
        return $status ? (AcademicStatus::tryFrom($status)?->label() ?? $status) : '-';
    }
}
