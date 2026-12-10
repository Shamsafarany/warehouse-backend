<?php

namespace App\Domains\Shared\Infrastructure\Support;

class LikePattern
{
    public const ESCAPE = '!';

    public static function contains(string $term): string
    {
        $term = mb_strtolower(trim($term));

        return '%' . str_replace(['!', '%', '_'], ['!!', '!%', '!_'], $term) . '%';
    }
}
