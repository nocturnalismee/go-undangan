<?php

namespace Tests\Feature\Support;

use App\Support\ThemeMotion;
use Tests\TestCase;

class ThemeMotionTest extends TestCase
{
    public function test_it_returns_an_allowlisted_preset(): void
    {
        $this->assertSame('fade-rise', ThemeMotion::preset(['preset' => 'fade-rise']));
        $this->assertSame('purnama-cover', ThemeMotion::preset(['preset' => 'purnama-cover']));
    }

    public function test_it_returns_null_for_absent_or_unknown_presets(): void
    {
        $this->assertNull(ThemeMotion::preset(null));
        $this->assertNull(ThemeMotion::preset([]));
        $this->assertNull(ThemeMotion::preset(['preset' => 'unknown']));
        $this->assertNull(ThemeMotion::preset(['preset' => 42]));
        $this->assertNull(ThemeMotion::preset('fade-rise'));
    }
}
