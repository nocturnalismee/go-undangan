<?php

namespace App\Support;

use RuntimeException;

class ThemeAssetPublisher
{
    public function __construct(
        private readonly ThemeManifestValidator $validator,
        private readonly string $themeRoot,
        private readonly string $publicRoot,
    ) {}

    public function publish(): int
    {
        $scan = $this->validator->scan();
        if ($scan['errors'] !== []) {
            throw new RuntimeException('Invalid theme catalog: '.implode(' ', $scan['errors']));
        }

        $this->ensureDirectory($this->publicRoot);
        $copied = 0;
        foreach ($scan['manifests'] as $key => $manifest) {
            $version = $manifest['version'];
            $destination = $this->publicRoot.'/'.$key.'/'.$version;
            $this->removeDirectory($destination);
            $this->ensureDirectory($destination);

            $preview = $manifest['preview'];
            $previewExtension = pathinfo($preview, PATHINFO_EXTENSION);
            $this->copyFile($this->themeRoot.'/'.$key.'/'.$preview, $destination.'/preview'.($previewExtension === '' ? '' : '.'.$previewExtension));
            $copied++;

            $sources = $this->assetSources($key, $scan['manifests']);
            $written = [];
            foreach ($sources as $source) {
                $relativePath = $source['path'];
                $sourcePath = $this->themeRoot.'/'.$source['theme'].'/'.$relativePath;
                $targetPath = $destination.'/'.$relativePath;

                if (isset($written[$relativePath]) && $written[$relativePath] !== $sourcePath) {
                    throw new RuntimeException("Theme '{$key}' has conflicting inherited asset path '{$relativePath}'.");
                }

                if (! isset($written[$relativePath])) {
                    $this->copyFile($sourcePath, $targetPath);
                    $written[$relativePath] = $sourcePath;
                    $copied++;
                }
            }
        }

        return $copied;
    }

    /**
     * @param  array<string, array<string, mixed>>  $manifests
     * @param  list<string>  $chain
     * @return array<string, array{theme: string, path: string}>
     */
    private function assetSources(string $key, array $manifests, array $chain = []): array
    {
        if (in_array($key, $chain, true)) {
            throw new RuntimeException("Theme inheritance cycle detected at '{$key}'.");
        }

        $manifest = $manifests[$key];
        $parent = $manifest['extends'] ?? null;
        $sources = is_string($parent)
            ? $this->assetSources($parent, $manifests, [...$chain, $key])
            : [];
        $assets = is_array($manifest['assets'] ?? null) ? $manifest['assets'] : [];

        foreach ($assets as $name => $path) {
            if (is_string($name) && is_string($path)) {
                $sources[$name] = ['theme' => $key, 'path' => $path];
            }
        }

        return $sources;
    }

    private function copyFile(string $source, string $destination): void
    {
        $this->ensureDirectory(dirname($destination));
        if (! copy($source, $destination)) {
            throw new RuntimeException("Could not publish theme file '{$source}'.");
        }
    }

    private function ensureDirectory(string $directory): void
    {
        if (! is_dir($directory) && ! mkdir($directory, 0755, true) && ! is_dir($directory)) {
            throw new RuntimeException("Could not create theme output directory '{$directory}'.");
        }
    }

    private function removeDirectory(string $directory): void
    {
        if (is_link($directory)) {
            unlink($directory);

            return;
        }

        if (! is_dir($directory)) {
            return;
        }

        foreach (scandir($directory) ?: [] as $entry) {
            if ($entry === '.' || $entry === '..') {
                continue;
            }

            $path = $directory.'/'.$entry;
            if (is_dir($path) && ! is_link($path)) {
                $this->removeDirectory($path);
            } else {
                unlink($path);
            }
        }

        rmdir($directory);
    }
}
