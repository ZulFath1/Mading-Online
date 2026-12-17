<?php

namespace App\Enums;

enum PostStatus: string
{
    case Draft = 'draft';
    case Pending = 'pending';
    case Published = 'published';
    case Rejected = 'rejected';
    case Hidden = 'hidden';
    case Archived = 'archived';

    public function label(): string
    {
        return match ($this) {
            self::Draft => 'Draf',
            self::Pending => 'Menunggu Moderasi',
            self::Published => 'Terbit',
            self::Rejected => 'Ditolak',
            self::Hidden => 'Disembunyikan',
            self::Archived => 'Diarsipkan',
        };
    }

    public function badgeClasses(): string
    {
        return match ($this) {
            self::Draft => 'bg-slate-100 text-slate-700',
            self::Pending => 'bg-amber-100 text-amber-800',
            self::Published => 'bg-emerald-100 text-emerald-800',
            self::Rejected => 'bg-rose-100 text-rose-800',
            self::Hidden => 'bg-purple-100 text-purple-800',
            self::Archived => 'bg-blue-100 text-blue-800',
        };
    }
}
