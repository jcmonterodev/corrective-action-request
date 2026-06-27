<?php

namespace App\Helpers;

class UserNameHelper
{
    public static function getFullName(
        ?string $firstname,
        ?string $middlename,
        ?string $lastname,
        ?string $extension = null
    ): string {
        $firstname  = trim($firstname  ?? '');
        $middlename = trim($middlename ?? '');
        $lastname   = trim($lastname   ?? '');
        $extension  = trim($extension  ?? '');

        if (!$firstname && !$lastname) return '';

        $middlePart = $middlename ? " {$middlename}" : '';

        if (!$extension) {
            return trim("{$lastname}, {$firstname}{$middlePart}");
        }

        return trim("{$lastname} {$extension}., {$firstname}{$middlePart}");
    }

    public static function getInitials(?string $firstname, ?string $lastname, ?string $middlename): string
    {
        return strtoupper(
            substr($firstname ?? '?', 0, 1) . substr($middlename ?? '?', 0, 1) .
                substr($lastname  ?? '',  0, 1)
        );
    }
}
