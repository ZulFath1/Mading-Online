<?php

namespace App\Enums;

enum RoleEnum: int
{
    case Admin = 1;
    case Dosen = 2;
    case Mahasiswa = 3;

    public function slug(): string
    {
        return match ($this) {
            self::Admin => 'admin',
            self::Dosen => 'dosen',
            self::Mahasiswa => 'mahasiswa',
        };
    }

    public function label(): string
    {
        return match ($this) {
            self::Admin => 'Admin Prodi',
            self::Dosen => 'Dosen',
            self::Mahasiswa => 'Mahasiswa',
        };
    }
}
