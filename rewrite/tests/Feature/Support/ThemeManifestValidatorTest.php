<?php

namespace Tests\Feature\Support;

use App\Support\ThemeManifestValidator;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Str;
use Tests\TestCase;

class ThemeManifestValidatorTest extends TestCase
{
    private string $root;

    protected function setUp(): void
    {
        parent::setUp();

        $this->root = storage_path('framework/testing/theme-validator-'.Str::random(8));
        File::ensureDirectoryExists($this->root.'/rw-uji');
        File::put($this->root.'/rw-uji/preview.svg', '<svg xmlns="http://www.w3.org/2000/svg"/>');
        File::put($this->root.'/rw-uji/license.json', '{"license":"test"}');
    }

    protected function tearDown(): void
    {
        File::deleteDirectory($this->root);

        parent::tearDown();
    }

    public function test_it_accepts_absent_or_allowlisted_motion(): void
    {
        $this->assertSame([], $this->errors($this->manifest()));

        $manifest = $this->manifest();
        $manifest['motion'] = ['preset' => 'fade-rise'];
        $this->assertSame([], $this->errors($manifest));

        $manifest['motion'] = ['preset' => 'purnama-cover'];
        $this->assertSame([], $this->errors($manifest));

        $manifest['motion'] = null;
        $this->assertSame([], $this->errors($manifest));
    }

    public function test_it_rejects_unknown_presets_and_malformed_motion(): void
    {
        $manifest = $this->manifest();
        $manifest['motion'] = ['preset' => 'unknown'];
        $this->assertContains('rw-uji: unknown motion format; expected {"preset":"<allowlisted name>"}.', $this->errors($manifest));

        $manifest['motion'] = ['preset' => 'fade-rise', 'extra' => true];
        $this->assertContains('rw-uji: unknown motion format; expected {"preset":"<allowlisted name>"}.', $this->errors($manifest));

        $manifest['motion'] = [];
        $this->assertContains('rw-uji: unknown motion format; expected {"preset":"<allowlisted name>"}.', $this->errors($manifest));

        $manifest['motion'] = 'fade-rise';
        $this->assertContains('rw-uji: unknown motion format; expected {"preset":"<allowlisted name>"}.', $this->errors($manifest));
    }

    /** @param array<string, mixed> $manifest */
    private function errors(array $manifest): array
    {
        File::put($this->root.'/rw-uji/theme.json', json_encode($manifest, JSON_THROW_ON_ERROR));

        return (new ThemeManifestValidator($this->root, []))->scan()['errors'];
    }

    /** @return array<string, mixed> */
    private function manifest(): array
    {
        return [
            'key' => 'rw-uji',
            'display_name' => 'Tema Uji',
            'version' => 1,
            'preview' => 'preview.svg',
            'assets' => [],
            'sections' => ['cover'],
            'options' => [],
            'tokens' => [],
        ];
    }
}
