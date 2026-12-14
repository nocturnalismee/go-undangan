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

        $index = (string) file_get_contents($this->output.'/index.html');

        foreach ($manifest['themes'] as $entry) {
            $file = $this->output.'/'.$entry['file'];

            $this->assertFileExists($file);
            $this->assertSame(hash('sha256', (string) file_get_contents($file)), $entry['sha256']);
            $this->assertNotSame('', $entry['display_name']);
            $this->assertGreaterThanOrEqual(1, $entry['version']);
            $this->assertContains('cover', $entry['sections']);
            $this->assertStringContainsString('href="'.$entry['file'].'"', $index);
            $this->assertStringContainsString(htmlspecialchars($entry['display_name'], ENT_QUOTES), $index);
        }
    }

    public function test_it_preserves_unrelated_files_and_removes_previously_generated_files(): void
    {
        File::ensureDirectoryExists($this->output);
        File::put($this->output.'/keep.html', 'keep');
        File::put($this->output.'/old.html', 'old');
        File::put(
            $this->output.'/manifest.json',
            json_encode(['themes' => [['file' => 'old.html']]], JSON_THROW_ON_ERROR),
        );

        $this->artisan('theme:fixtures', ['--output' => $this->output])->assertSuccessful();

        $this->assertFileExists($this->output.'/keep.html');
        $this->assertFileDoesNotExist($this->output.'/old.html');
        $this->assertFileExists($this->output.'/manifest.json');
    }

    public function test_it_refuses_to_run_in_production(): void
    {
        $this->app['env'] = 'production';

        $this->artisan('theme:fixtures', ['--output' => $this->output])->assertFailed();

        $this->assertDirectoryDoesNotExist($this->output);
    }
}
