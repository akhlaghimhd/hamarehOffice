<?php

namespace App\Support;

final class PermissionScope
{
    public const SELF = 'self';
    public const UNIT = 'unit';
    public const AGENCY = 'agency';
    public const COMPANY = 'company';
    public const SYSTEM = 'system';

    public const ALL = [self::SELF, self::UNIT, self::AGENCY, self::COMPANY, self::SYSTEM];

    public static function maximumForRole(string $roleScope): string
    {
        return match ($roleScope) {
            'company' => self::COMPANY,
            'agency' => self::AGENCY,
            'system' => self::SYSTEM,
            default => self::SELF,
        };
    }
}
