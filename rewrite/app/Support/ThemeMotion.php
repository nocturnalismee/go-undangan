<?php

namespace App\Support;

final class ThemeMotion
{
    /** @var list<string> */
    public const PRESETS = ['fade-rise', 'purnama-cover'];

    public static function preset(mixed $motion): ?string
    {
        if (! is_array($motion) || array_is_list($motion)) {
            return null;
        }

        $preset = $motion['preset'] ?? null;

        return is_string($preset) && in_array($preset, self::PRESETS, true) ? $preset : null;
    }
}
