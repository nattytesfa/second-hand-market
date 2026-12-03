<?php

namespace App\Enums;

enum ItemStatus: string
{
    case Pending = 'pending';
    case Active = 'active';
    case Sold = 'sold';
    case Rejected = 'rejected';

    /**
     * @return list<string>
     */
    public static function values(): array
    {
        return array_column(self::cases(), 'value');
    }
}
