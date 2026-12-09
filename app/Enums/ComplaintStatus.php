<?php

namespace App\Enums;

enum ComplaintStatus: string
{
    case Reported = 'reported';
    case InProgress = 'in_progress';
    case Resolved = 'resolved';
    case Rejected = 'rejected';

    public function label(): string
    {
        return match ($this) {
            self::Reported => 'Dilaporkan',
            self::InProgress => 'Diproses',
            self::Resolved => 'Selesai',
            self::Rejected => 'Ditolak',
        };
    }
}
