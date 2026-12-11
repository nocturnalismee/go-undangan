<?php

namespace App\Support;

use App\Enums\AssetVisibility;
use App\Models\StoredAsset;
use DateTimeInterface;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use LogicException;

class StoredAssetUrls
{
    public function public(StoredAsset $asset): string
    {
        if ($asset->visibility !== AssetVisibility::Public) {
            throw new LogicException('Private assets cannot be exposed with a public URL.');
        }

        return Storage::disk($asset->disk)->url($asset->key);
    }

    public function temporary(StoredAsset $asset, DateTimeInterface $expiresAt): string
    {
        Gate::authorize('view', $asset);

        return Storage::disk($asset->disk)->temporaryUrl($asset->key, $expiresAt);
    }
}
