<?php

namespace Tests\Feature\Support;

use App\Support\ThemeStyle;
use Tests\TestCase;

class ThemeStyleTest extends TestCase
{
    public function test_it_converts_string_tokens_into_css_custom_properties(): void
    {
        $this->assertSame(
            '--theme-color-accent:#b7664f;--theme-space-section:4rem',
            ThemeStyle::inline(['color.accent' => '#b7664f', 'space.section' => '4rem']),
        );
    }

    public function test_it_ignores_non_string_keys_and_values(): void
    {
        $this->assertSame(
            '--theme-color-accent:#fff',
            ThemeStyle::inline(['color.accent' => '#fff', 'nested' => ['x'], 3 => 'bad']),
        );
    }

    public function test_it_returns_an_empty_string_for_non_array_tokens(): void
    {
        $this->assertSame('', ThemeStyle::inline(null));
        $this->assertSame('', ThemeStyle::inline('nope'));
    }
}
