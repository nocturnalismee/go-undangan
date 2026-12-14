<?php

namespace App\Support;

use Illuminate\Support\Facades\Cache;
use RuntimeException;

class ThemeRegistry
{
    public function __construct(
        private readonly ThemeManifestValidator $validator,
        private readonly ?string $themeRoot = null,
    ) {}

    /** @return array<string, array<string, mixed>> */
    public function all(): array
    {
        $root = $this->themeRoot ?? resource_path('themes');
        $manifestFiles = glob($root.'/*/{theme,license}.json', GLOB_BRACE) ?: [];
        sort($manifestFiles);

        $fingerprintParts = [];
        foreach ($manifestFiles as $manifestFile) {
            $hash = hash_file('sha256', $manifestFile);
            $fingerprintParts[] = $manifestFile.':'.($hash === false ? '' : $hash);
        }

        $fingerprint = hash('sha256', implode('|', $fingerprintParts));

        return Cache::remember('theme-registry:v1:'.$fingerprint, now()->addHour(), function (): array {
            $scan = $this->validator->scan();

            if ($scan['errors'] !== []) {
                throw new RuntimeException('Invalid theme catalog: '.implode(' ', $scan['errors']));
            }

            $resolved = [];
            foreach (array_keys($scan['manifests']) as $key) {
                $resolved[$key] = $this->resolve($key, $scan['manifests']);
            }

            return $resolved;
        });
    }

    /** @return array<string, mixed>|null */
    public function find(string $key): ?array
    {
        return $this->all()[$key] ?? null;
    }

    /**
     * @param  array<string, array<string, mixed>>  $manifests
     * @param  list<string>  $chain
     * @return array<string, mixed>
     */
    private function resolve(string $key, array $manifests, array $chain = []): array
    {
        if (in_array($key, $chain, true)) {
            throw new RuntimeException("Theme inheritance cycle detected at '{$key}'.");
        }

        $manifest = $manifests[$key];
        $parentKey = $manifest['extends'] ?? null;
        if (! is_string($parentKey)) {
            return $manifest;
        }

        $parent = $this->resolve($parentKey, $manifests, [...$chain, $key]);

        foreach (['assets', 'options', 'tokens'] as $keyName) {
            $parentValues = is_array($parent[$keyName] ?? null) ? $parent[$keyName] : [];
            $childValues = is_array($manifest[$keyName] ?? null) ? $manifest[$keyName] : [];
            $manifest[$keyName] = array_replace($parentValues, $childValues);
        }

        if (! array_key_exists('motion', $manifest) && array_key_exists('motion', $parent)) {
            $manifest['motion'] = $parent['motion'];
        } elseif (is_array($manifest['motion'] ?? null)) {
            $parentMotion = is_array($parent['motion'] ?? null) ? $parent['motion'] : [];
            $manifest['motion'] = array_replace($parentMotion, $manifest['motion']);
        }

        $parentSections = is_array($parent['sections'] ?? null) ? $parent['sections'] : [];
        $childSections = is_array($manifest['sections'] ?? null) ? $manifest['sections'] : [];
        $manifest['sections'] = array_values(array_unique([...$parentSections, ...$childSections]));

        return $manifest;
    }
}
