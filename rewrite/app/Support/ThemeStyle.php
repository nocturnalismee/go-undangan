<?php

namespace App\Support;

final class ThemeStyle
{
    public static function inline(mixed $tokens): string
    {
        if (! is_array($tokens)) {
            return '';
        }

        $styles = [];
        foreach ($tokens as $key => $value) {
            if (is_string($key) && is_string($value)) {
                $styles[] = '--theme-'.str_replace('.', '-', $key).':'.$value;
            }
        }

        return implode(';', $styles);
    }
}
