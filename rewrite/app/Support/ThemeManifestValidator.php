<?php

namespace App\Support;

use JsonException;

class ThemeManifestValidator
{
    /** @param list<string> $retiredKeys */
    public function __construct(
        private readonly ?string $themeRoot = null,
        private readonly array $retiredKeys = [],
    ) {}

    /**
     * @return array{manifests: array<string, array<string, mixed>>, errors: list<string>}
     */
    public function scan(): array
    {
        $root = $this->themeRoot ?? resource_path('themes');
        $directories = is_dir($root) ? (glob($root.'/*', GLOB_ONLYDIR) ?: []) : [];
        $manifests = [];
        $errors = [];

        foreach ($directories as $directory) {
            $folder = basename($directory);
            $manifestPath = $directory.'/theme.json';
            $licensePath = $directory.'/license.json';

            if (! is_file($manifestPath) || ! is_file($licensePath)) {
                $errors[] = "{$folder}: theme.json and license.json are required.";

                continue;
            }

            try {
                $manifest = json_decode((string) file_get_contents($manifestPath), true, flags: JSON_THROW_ON_ERROR);
                $license = json_decode((string) file_get_contents($licensePath), true, flags: JSON_THROW_ON_ERROR);
            } catch (JsonException $exception) {
                $errors[] = "{$folder}: invalid JSON (".$exception->getMessage().').';

                continue;
            }

            if (! is_array($manifest) || array_is_list($manifest)) {
                $errors[] = "{$folder}: theme manifest must be a JSON object.";

                continue;
            }

            if (! is_array($license) || $license === [] || array_is_list($license)) {
                $errors[] = "{$folder}: license metadata must be a non-empty JSON object.";
            }

            $key = $manifest['key'] ?? null;
            if (! is_string($key) || ! preg_match('/^[a-z0-9]+(?:-[a-z0-9]+)*$/', $key)) {
                $errors[] = "{$folder}: key must use lowercase kebab-case.";
            } elseif ($key !== $folder) {
                $errors[] = "{$folder}: directory name must match manifest key '{$key}'.";
            } elseif (isset($manifests[$key])) {
                $errors[] = "{$folder}: duplicate theme key '{$key}'.";
            } else {
                $manifests[$key] = $manifest;
            }

            if (! is_string($manifest['display_name'] ?? null) || trim($manifest['display_name']) === '') {
                $errors[] = "{$folder}: display_name is required.";
            }

            if (! is_int($manifest['version'] ?? null) || $manifest['version'] < 1) {
                $errors[] = "{$folder}: version must be a positive integer.";
            }

            if (! $this->validFile($directory, $manifest['preview'] ?? null)) {
                $errors[] = "{$folder}: preview must reference a file inside the theme directory.";
            }

            $assets = $manifest['assets'] ?? null;
            if (! is_array($assets) || (array_is_list($assets) && $assets !== [])) {
                $errors[] = "{$folder}: assets must be an object of relative file paths.";
            } else {
                foreach ($assets as $assetName => $assetPath) {
                    if (! is_string($assetName) || ! preg_match('/^[a-zA-Z][a-zA-Z0-9_-]*$/', $assetName)
                        || ! $this->validFile($directory, $assetPath)) {
                        $errors[] = "{$folder}: asset '{$assetName}' must have a valid name and reference a file inside the theme directory.";
                    }
                }
            }

            $this->validateSections($folder, $manifest['sections'] ?? null, $errors);
            $this->validateOptions($folder, $manifest['options'] ?? null, $errors);
            $this->validateTokens($folder, $manifest['tokens'] ?? null, $errors);
            $this->validateMotion($folder, $manifest['motion'] ?? null, $errors);

            if (isset($manifest['extends']) && (! is_string($manifest['extends'])
                || ! preg_match('/^[a-z0-9]+(?:-[a-z0-9]+)*$/', $manifest['extends']))) {
                $errors[] = "{$folder}: extends must be a theme key.";
            }
        }

        $retiredKeys = $this->retiredKeys;
        if ($retiredKeys === [] && app()->bound('config')) {
            $retiredKeys = (array) config('themes.retired_keys', []);
        }

        foreach ($manifests as $key => $manifest) {
            $parent = $manifest['extends'] ?? null;
            if (is_string($parent) && ! isset($manifests[$parent])) {
                $errors[] = "{$key}: parent theme '{$parent}' does not exist.";
            }

            if (in_array($key, $retiredKeys, true)) {
                $errors[] = "{$key}: key is retired and cannot be reused.";
            }
        }

        $errors = array_merge($errors, $this->inheritanceErrors($manifests));

        return ['manifests' => $manifests, 'errors' => array_values(array_unique($errors))];
    }

    private function validFile(string $directory, mixed $relativePath): bool
    {
        if (! is_string($relativePath) || $relativePath === '' || str_contains($relativePath, '\\')) {
            return false;
        }

        if (str_starts_with($relativePath, '/') || preg_match('/^[A-Za-z]:/', $relativePath)) {
            return false;
        }

        $segments = explode('/', $relativePath);
        if (in_array('..', $segments, true) || in_array('', $segments, true)) {
            return false;
        }

        $themeRealPath = realpath($directory);
        $fileRealPath = realpath($directory.'/'.$relativePath);

        return $themeRealPath !== false
            && $fileRealPath !== false
            && str_starts_with($fileRealPath, $themeRealPath.DIRECTORY_SEPARATOR)
            && is_file($fileRealPath);
    }

    /** @param list<string> $errors */
    private function validateSections(string $folder, mixed $sections, array &$errors): void
    {
        $allowed = ['cover', 'couple', 'family', 'events', 'gallery', 'video', 'music', 'gift', 'wishlist', 'rsvp', 'closing', 'footer'];

        if (! is_array($sections) || ! array_is_list($sections)) {
            $errors[] = "{$folder}: sections must be a list of allowlisted section keys.";

            return;
        }

        foreach ($sections as $section) {
            if (! is_string($section) || ! in_array($section, $allowed, true)) {
                $errors[] = "{$folder}: section '{$section}' is not allowlisted.";
            }
        }

        if (count($sections) !== count(array_unique($sections))) {
            $errors[] = "{$folder}: sections must not contain duplicates.";
        }
    }

    /** @param list<string> $errors */
    private function validateOptions(string $folder, mixed $options, array &$errors): void
    {
        if (! is_array($options) || (array_is_list($options) && $options !== [])) {
            $errors[] = "{$folder}: options must be an object.";

            return;
        }

        foreach ($options as $key => $option) {
            if (! is_string($key) || ! preg_match('/^[a-z][a-z0-9_]*$/', $key) || ! is_array($option)) {
                $errors[] = "{$folder}: each option needs a valid key and object definition.";

                continue;
            }

            $type = $option['type'] ?? null;
            $default = $option['default'] ?? null;
            $valid = match ($type) {
                'select' => is_array($option['values'] ?? null)
                    && array_is_list($option['values'])
                    && $option['values'] !== []
                    && count(array_filter($option['values'], 'is_string')) === count($option['values'])
                    && is_string($default)
                    && in_array($default, $option['values'], true),
                'color' => is_string($default) && preg_match('/^#[0-9a-fA-F]{6}$/', $default) === 1,
                'boolean' => is_bool($default),
                default => false,
            };

            if (! $valid) {
                $errors[] = "{$folder}: option '{$key}' has an invalid type or default.";
            }
        }
    }

    /** @param list<string> $errors */
    private function validateTokens(string $folder, mixed $tokens, array &$errors): void
    {
        if (! is_array($tokens) || (array_is_list($tokens) && $tokens !== [])) {
            $errors[] = "{$folder}: tokens must be an object of scalar string values.";

            return;
        }

        foreach ($tokens as $key => $value) {
            if (! is_string($key) || ! preg_match('/^[a-z][a-z0-9.-]*$/', $key)
                || ! is_string($value) || trim($value) === '' || strlen($value) > 120
                || preg_match('/<|>|[{};]|url\s*\(|expression\s*\(|javascript:/i', $value) === 1) {
                $errors[] = "{$folder}: token '{$key}' has an invalid key or value.";
            }
        }
    }

    /** @param list<string> $errors */
    private function validateMotion(string $folder, mixed $motion, array &$errors): void
    {
        if ($motion === null) {
            return;
        }

        if (! is_array($motion) || array_is_list($motion) || count($motion) !== 1
            || ! array_key_exists('preset', $motion) || ThemeMotion::preset($motion) === null) {
            $errors[] = "{$folder}: unknown motion format; expected {\"preset\":\"fade-rise\"} (or another allowlisted preset).";
        }
    }

    /** @param array<string, array<string, mixed>> $manifests
     * @return list<string>
     */
    private function inheritanceErrors(array $manifests): array
    {
        $errors = [];

        foreach ($manifests as $key => $manifest) {
            $seen = [$key => true];
            $parent = $manifest['extends'] ?? null;

            while (is_string($parent) && isset($manifests[$parent])) {
                if (isset($seen[$parent])) {
                    $errors[] = "{$key}: theme inheritance contains a cycle at '{$parent}'.";
                    break;
                }

                $seen[$parent] = true;
                $parent = $manifests[$parent]['extends'] ?? null;
            }
        }

        return $errors;
    }
}
