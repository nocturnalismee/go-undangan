<?php

declare(strict_types=1);

$themeRoot = __DIR__.'/../resources/themes';
$directories = is_dir($themeRoot) ? glob($themeRoot.'/*', GLOB_ONLYDIR) : [];

if ($directories === []) {
    fwrite(STDOUT, "No built-in themes yet; theme manifest validation will run when resources/themes is populated.\n");
    exit(0);
}

$keys = [];
$errors = [];

$validateFile = static function (string $themeDirectory, mixed $relativePath): bool {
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

    $themeRealPath = realpath($themeDirectory);
    $fileRealPath = realpath($themeDirectory.'/'.$relativePath);

    return $themeRealPath !== false
        && $fileRealPath !== false
        && str_starts_with($fileRealPath, $themeRealPath.DIRECTORY_SEPARATOR)
        && is_file($fileRealPath);
};

foreach ($directories as $directory) {
    $manifestPath = $directory.'/theme.json';
    $licensePath = $directory.'/license.json';
    $folder = basename($directory);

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

    if (! is_array($license) || array_is_list($license)) {
        $errors[] = "{$folder}: license metadata must be a JSON object.";
    }

    $key = $manifest['key'] ?? null;

    if (! is_string($key) || ! preg_match('/^[a-z0-9]+(?:-[a-z0-9]+)*$/', $key)) {
        $errors[] = "{$folder}: key must use lowercase kebab-case.";
    } elseif ($key !== $folder) {
        $errors[] = "{$folder}: directory name must match manifest key '{$key}'.";
    } elseif (isset($keys[$key])) {
        $errors[] = "{$folder}: duplicate theme key '{$key}'.";
    } else {
        $keys[$key] = true;
    }

    if (! is_int($manifest['version'] ?? null) || $manifest['version'] < 1) {
        $errors[] = "{$folder}: version must be a positive integer.";
    }

    if (! $validateFile($directory, $manifest['preview'] ?? null)) {
        $errors[] = "{$folder}: preview must reference a file inside the theme directory.";
    }

    if (! is_array($manifest['assets'] ?? null)) {
        $errors[] = "{$folder}: assets must be an object of relative file paths.";

        continue;
    }

    foreach ($manifest['assets'] as $assetName => $assetPath) {
        if (! is_string($assetName) || ! $validateFile($directory, $assetPath)) {
            $errors[] = "{$folder}: asset '{$assetName}' must reference a file inside the theme directory.";
        }
    }
}

if ($errors !== []) {
    fwrite(STDERR, implode("\n", $errors)."\n");
    exit(1);
}

fwrite(STDOUT, 'Validated '.count($directories)." theme manifest(s).\n");
