<?php

namespace App\Support;

final class Roles
{
    public const STUDENT = 'student';

    public const LECTURER = 'lecturer';

    public const STAFF = 'staff';

    public const ADMIN_OFFICE = 'admin_office';

    public const FACILITY_MANAGER = 'facility_manager';

    public const ADMIN = 'admin';

    /** @return list<string> */
    public static function all(): array
    {
        return [
            self::STUDENT,
            self::LECTURER,
            self::STAFF,
            self::ADMIN_OFFICE,
            self::FACILITY_MANAGER,
            self::ADMIN,
        ];
    }

    /** Roles considered "pengguna layanan" (student/lecturer/staff). @return list<string> */
    public static function serviceUsers(): array
    {
        return [self::STUDENT, self::LECTURER, self::STAFF];
    }

    /** Roles that may process letters. @return list<string> */
    public static function letterProcessors(): array
    {
        return [self::ADMIN_OFFICE, self::ADMIN];
    }

    /** Roles that may manage facilities & approve bookings & handle complaints. @return list<string> */
    public static function facilityManagers(): array
    {
        return [self::FACILITY_MANAGER, self::ADMIN];
    }

    /** Roles that may manage announcements. @return list<string> */
    public static function announcementManagers(): array
    {
        return [self::ADMIN_OFFICE, self::ADMIN];
    }

    public static function label(string $code): string
    {
        return match ($code) {
            self::STUDENT => 'Mahasiswa',
            self::LECTURER => 'Dosen',
            self::STAFF => 'Tenaga Kependidikan',
            self::ADMIN_OFFICE => 'Petugas Administrasi',
            self::FACILITY_MANAGER => 'Pengelola Fasilitas',
            self::ADMIN => 'Administrator',
            default => $code,
        };
    }
}
