<?php

namespace App\Utils;

class Helper
{
    public static function formatEachSentenceWordToUcFirst(string $sentence): string
    {
        return implode(
            ' ', 
            array_map(
                fn (string $word): string => ucfirst($word), 
                explode(' ', $sentence)
            )
        );
    }
}