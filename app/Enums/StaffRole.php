<?php

namespace App\Enums;

/**
 * The roles that moderate content, listed from lowest to highest.
 */
enum StaffRole: string
{
    case MODERATOR = 'moderator';
    case ADMINISTRATOR = 'administrator';
    case SUPER_ADMIN = 'super-admin';

    /**
     * This role's name and the names of every role above it.
     *
     * @return list<string>
     */
    public function andAbove(): array
    {
        $cases = self::cases();

        return array_map(
            fn (self $role): string => $role->value,
            array_slice($cases, (int) array_search($this, $cases, true)),
        );
    }
}
