<?php

namespace App\Support;

final class LikePattern
{
    /**
     * Build a literal "contains" pattern for queries that use
     * "LIKE ? ESCAPE '!'". User-supplied % and _ never act as wildcards.
     */
    public static function contains(string $term): string
    {
        $escaped = str_replace(['!', '%', '_'], ['!!', '!%', '!_'], $term);

        return '%'.$escaped.'%';
    }
}
