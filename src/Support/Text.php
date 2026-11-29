<?php
declare(strict_types=1);
namespace App\Support;

final class Text
{
    public static function truncate(string $value, int $length): string
    {
        if (preg_match_all('/./us', $value, $matches) === false) return substr($value, 0, $length);
        return implode('', array_slice($matches[0], 0, $length));
    }
}
