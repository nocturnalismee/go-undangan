<?php

namespace App\Console\Commands;

use App\Support\ThemeFixtureRenderer;
use App\Support\ThemeRegistry;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\File;

#[Signature('theme:fixtures {--output= : Directory for the generated HTML fixtures}')]
#[Description('Render every catalog theme with synthetic invitation content')]
class RenderThemeFixtures extends Command
{
    public function handle(ThemeRegistry $themes, ThemeFixtureRenderer $renderer): int
    {
        if (app()->environment('production')) {
            $this->error('Theme fixtures cannot be generated in production.');

            return self::FAILURE;
        }

        $output = trim((string) $this->option('output'));
        $output = $output !== '' ? $output : public_path('theme-fixtures');

        $rendered = [];

        foreach ($themes->all() as $key => $theme) {
            $rendered[$key] = ['theme' => $theme, 'html' => $renderer->render($theme)];
        }

        File::ensureDirectoryExists($output);
        $this->removePreviousFixtures($output);

        $entries = [];

        foreach ($rendered as $key => $item) {
            $theme = $item['theme'];
            $html = $item['html'];

            if (File::put($output.'/'.$key.'.html', $html) === false) {
                $this->error('Unable to write theme fixture ['.$key.'] to '.$output);

                return self::FAILURE;
            }

            $entries[] = [
                'key' => $key,
                'display_name' => (string) ($theme['display_name'] ?? $key),
                'version' => (int) ($theme['version'] ?? 1),
                'sections' => array_values((array) ($theme['sections'] ?? [])),
                'file' => $key.'.html',
                'sha256' => hash('sha256', $html),
            ];
        }

        if (File::put(
            $output.'/manifest.json',
            json_encode(['themes' => $entries], JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE)."\n",
        ) === false) {
            $this->error('Unable to write the theme fixture manifest to '.$output);

            return self::FAILURE;
        }

        if (File::put($output.'/index.html', $this->index($entries)) === false) {
            $this->error('Unable to write the theme fixture index to '.$output);

            return self::FAILURE;
        }

        $this->info('Rendered '.count($entries).' theme fixture(s) to '.$output);

        return self::SUCCESS;
    }

    private function removePreviousFixtures(string $output): void
    {
        $manifestPath = $output.'/manifest.json';

        if (File::isFile($manifestPath)) {
            $manifest = json_decode((string) File::get($manifestPath), true);
            $themes = is_array($manifest) ? ($manifest['themes'] ?? []) : [];

            foreach ((array) $themes as $entry) {
                $file = is_array($entry) ? ($entry['file'] ?? null) : null;

                if (is_string($file) && $file !== '' && basename($file) === $file) {
                    File::delete($output.'/'.$file);
                }
            }
        }

        File::delete([$output.'/index.html', $manifestPath]);
    }

    /** @param list<array{key: string, display_name: string, version: int, sections: list<string>, file: string, sha256: string}> $entries */
    private function index(array $entries): string
    {
        $items = '';

        foreach ($entries as $entry) {
            $name = htmlspecialchars($entry['display_name'], ENT_QUOTES);
            $file = htmlspecialchars($entry['file'], ENT_QUOTES);

            $items .= "        <li><a href=\"{$file}\">{$name}</a> <span>v{$entry['version']}</span></li>\n";
        }

        return <<<HTML
<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex,nofollow">
    <title>Theme fixtures</title>
</head>
<body>
    <h1>Theme fixtures</h1>
    <ul>
{$items}    </ul>
</body>
</html>

HTML;
    }
}
