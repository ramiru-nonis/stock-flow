<?php

namespace App\Enums;

/** Sanctum token abilities. */
enum ApiAbility: string
{
    case Read = 'inventory:read';
    case WriteStock = 'stock:write';

    /** @return list<string> */
    public static function values(): array
    {
        return array_column(self::cases(), 'value');
    }
}
