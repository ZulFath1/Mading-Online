<?php

namespace App\Enums;

enum PostType: string
{
    case Pengumuman = 'pengumuman';
    case Karya = 'karya';
    case Kegiatan = 'kegiatan';
    case Info = 'info';

    public function label(): string
    {
        return match ($this) {
            self::Pengumuman => 'Pengumuman',
            self::Karya => 'Karya',
            self::Kegiatan => 'Kegiatan',
            self::Info => 'Informasi',
        };
    }
}
