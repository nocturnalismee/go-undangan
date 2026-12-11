<?php

declare(strict_types=1);
use App\Support\ThemeAssetPublisher;
use App\Support\ThemeManifestValidator;

require __DIR__.'/../vendor/autoload.php';

$projectRoot = dirname(__DIR__);
$themeRoot = $projectRoot.'/resources/themes';
$themeConfig = require $projectRoot.'/config/themes.php';
$validator = new ThemeManifestValidator($themeRoot, $themeConfig['retired_keys']);
$publisher = new ThemeAssetPublisher($validator, $themeRoot, $projectRoot.'/public/themes');

try {
    $count = $publisher->publish();
} catch (RuntimeException $exception) {
    fwrite(STDERR, $exception->getMessage()."\n");
    exit(1);
}

fwrite(STDOUT, "Published {$count} built-in theme file(s).\n");
