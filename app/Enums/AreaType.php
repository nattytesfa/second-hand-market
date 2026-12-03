<?php

namespace App\Enums;

enum AreaType: string
{
    case SubCity = 'sub_city';
    case Kebele = 'kebele';
    case Neighborhood = 'neighborhood';

    /**
     * @return list<string>
     */
    public static function values(): array
    {
        return array_column(self::cases(), 'value');
    }
}
