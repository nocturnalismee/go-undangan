<?php

declare(strict_types=1);
use App\Support\ThemeManifestValidator;

require __DIR__.'/../vendor/autoload.php';

$themeRoot = __DIR__.'/../resources/themes';
$result = (new ThemeManifestValidator($themeRoot))->scan();

if ($result['errors'] !== []) {
    fwrite(STDERR, implode("\n", $result['errors'])."\n");
    exit(1);
}

if ($result['manifests'] === []) {
    fwrite(STDOUT, "No built-in themes yet; theme manifest validation will run when resources/themes is populated.\n");
    exit(0);
}

fwrite(STDOUT, 'Validated '.count($result['manifests'])." theme manifest(s).\n");
