<?php

namespace Tests\Feature\Console;

use App\Support\ThemeRegistry;
use Illuminate\Support\Facades\File;
use Tests\TestCase;

class RenderThemeFixturesTest extends TestCase
{
    private string $output;

    protected function setUp(): void
    {
        parent::setUp();

        $this->output = storage_path('framework/testing/theme-fixtures');
        File::deleteDirectory($this->output);
    }

    protected function tearDown(): void
    {
        File::deleteDirectory($this->output);

        parent::tearDown();
    }

    public function test_it_writes_a_fixture_for_every_catalog_theme(): void
    {
        $this->artisan('theme:fixtures', ['--output' => $this->output])->assertSuccessful();

        $keys = array_keys(app(ThemeRegistry::class)->all());

        foreach ($keys as $key) {
            $this->assertFileExists($this->output.'/'.$key.'.html');
        }

        $this->assertFileExists($this->output.'/index.html');
        $manifest = json_decode((string) file_get_contents($this->output.'/manifest.json'), true);

        $this->assertSame($keys, array_column($manifest['themes'], 'key'));
        $this->assertSame(64, strlen($manifest['themes'][0]['sha256']));
        $this->assertFileExists($this->output.'/'.$manifest['themes'][0]['file']);
    }

    public function test_it_refuses_to_run_in_production(): void
    {
        $this->app['env'] = 'production';

        $this->artisan('theme:fixtures', ['--output' => $this->output])->assertFailed();

        $this->assertDirectoryDoesNotExist($this->output);
    }
}
