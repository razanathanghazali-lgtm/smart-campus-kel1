<?php

namespace App\Enums;

enum LetterStatus: string
{
    case Pending = 'pending';
    case Processing = 'processing';
    case Approved = 'approved';
    case Rejected = 'rejected';

    public function label(): string
    {
        return match ($this) {
            self::Pending => 'Menunggu',
            self::Processing => 'Diproses',
            self::Approved => 'Disetujui',
            self::Rejected => 'Ditolak',
        };
    }
}
