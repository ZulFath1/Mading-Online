<?php

namespace App\Enums;

enum ReportStatus: string
{
    case Open = 'open';
    case ResolvedHidden = 'resolved_hidden';
    case Dismissed = 'dismissed';

    public function label(): string
    {
        return match ($this) {
            self::Open => 'Terbuka',
            self::ResolvedHidden => 'Konten Disembunyikan',
            self::Dismissed => 'Ditolak',
        };
    }
}
