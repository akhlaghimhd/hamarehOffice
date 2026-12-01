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

    public static function rank(?string $scope): int
    {
        return match ($scope) {
            self::SELF => 1,
            self::UNIT => 2,
            self::AGENCY => 3,
            self::COMPANY => 4,
            self::SYSTEM => 5,
            default => 0,
        };
    }

    public static function maximumForRole(?string $roleScope, ?string $agencyId = null): string
    {
        // Older local databases may contain roles created before role scope was required.
        // Resolve those conservatively from their agency ownership, otherwise keep them
        // within company scope; system scope is never inferred from a missing value.
        return match ($roleScope) {
            'company' => self::COMPANY,
            'agency', 'agency_template' => self::AGENCY,
            'system' => self::SYSTEM,
            null, '' => $agencyId !== null ? self::AGENCY : self::COMPANY,
            default => self::SELF,
        };
    }
}
