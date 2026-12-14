<?php

namespace Tests\Feature\Support;

use App\Support\ThemeManifestValidator;
use App\Support\ThemeRegistry;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Str;
use Tests\TestCase;

class ThemeRegistryTest extends TestCase
{
    private string $root;

    protected function setUp(): void
    {
        parent::setUp();

        $this->root = storage_path('framework/testing/theme-registry-'.Str::random(8));
        File::ensureDirectoryExists($this->root.'/rw-induk');
        File::ensureDirectoryExists($this->root.'/rw-anak');
        File::put($this->root.'/rw-induk/preview.svg', '<svg xmlns="http://www.w3.org/2000/svg"/>');
        File::put($this->root.'/rw-anak/preview.svg', '<svg xmlns="http://www.w3.org/2000/svg"/>');
        File::put($this->root.'/rw-induk/license.json', '{"license":"test"}');
        File::put($this->root.'/rw-anak/license.json', '{"license":"test"}');
    }

    protected function tearDown(): void
    {
        File::deleteDirectory($this->root);

        parent::tearDown();
    }

    public function test_a_child_inherits_its_parent_motion_and_can_disable_it(): void
    {
        $this->writeTheme('rw-induk', ['motion' => ['preset' => 'fade-rise']]);
        $this->writeTheme('rw-anak', ['extends' => 'rw-induk']);

        $themes = $this->registry()->all();
        $this->assertSame(['preset' => 'fade-rise'], $themes['rw-anak']['motion']);

        $this->writeTheme('rw-anak', ['extends' => 'rw-induk', 'motion' => null]);

        $themes = $this->registry()->all();
        $this->assertArrayHasKey('motion', $themes['rw-anak']);
        $this->assertNull($themes['rw-anak']['motion']);
    }

    private function registry(): ThemeRegistry
    {
        return new ThemeRegistry(new ThemeManifestValidator($this->root, []), $this->root);
    }

    /** @param array<string, mixed> $extra */
    private function writeTheme(string $key, array $extra): void
    {
        $manifest = [
            'key' => $key,
            'display_name' => $key,
            'version' => 1,
            'preview' => 'preview.svg',
            'assets' => [],
            'sections' => ['cover'],
            'options' => [],
            'tokens' => [],
            ...$extra,
        ];

        File::put($this->root.'/'.$key.'/theme.json', json_encode($manifest, JSON_THROW_ON_ERROR));
    }
}
