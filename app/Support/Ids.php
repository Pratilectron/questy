<?php

namespace App\Support;

final class Ids
{
    public static function make(string $prefix): string
    {
        return $prefix.'_'.bin2hex(random_bytes(8));
    }

    public static function token(): string
    {
        return bin2hex(random_bytes(16));
    }
}
