<?php

namespace App\Support;

/**
 * Peran aplikasi (PRD Pengguna & peran): hanya super admin dan peserta.
 */
class AppPermissions
{
    public const ROLE_SUPER_ADMIN = 'super-admin';

    public const ROLE_PESERTA = 'peserta';

    /** @var list<string> */
    public const SYSTEM_ROLES = [self::ROLE_SUPER_ADMIN, self::ROLE_PESERTA];

    /** @var array<string, string> */
    public const ROLE_LABELS = [
        self::ROLE_SUPER_ADMIN => 'Super Admin',
        self::ROLE_PESERTA => 'Peserta',
    ];
}
