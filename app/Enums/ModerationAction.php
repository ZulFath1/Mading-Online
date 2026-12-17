<?php

namespace App\Enums;

enum ModerationAction: string
{
    case Approve = 'approve';
    case Reject = 'reject';
    case Revise = 'revise';

    public function label(): string
    {
        return match ($this) {
            self::Approve => 'Disetujui',
            self::Reject => 'Ditolak',
            self::Revise => 'Minta Revisi',
        };
    }
}
