<?php

namespace App\Support;

final class VerificationTools
{
    public static function sheets(): array
    {
        return config('verification_tools.sheets');
    }

    public static function canonical(string $name): string
    {
        $key = strtoupper(trim(preg_replace('/\s+/', ' ', $name)));
        return config('verification_tools.aliases')[$key] ?? $key;
    }
}