<?php

namespace App\Support;

use App\Enums\AssetVisibility;
use App\Enums\UploadCategory;
use App\Models\StoredAsset;
use App\Models\Tenant;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Throwable;

class StoredAssetStorage
{
    public function store(UploadedFile $file, UploadCategory $category, ?int $tenantId = null): StoredAsset
    {
        if ($tenantId === null) {
            Gate::authorize('create', StoredAsset::class);
        } else {
            Gate::authorize('update', Tenant::findOrFail($tenantId));
        }

        Validator::make(['file' => $file], [
            'file' => [
                'required',
                'file',
                'mimetypes:'.implode(',', $category->allowedMimeTypes()),
                'max:'.$category->maxKilobytes(),
            ],
        ])->validate();

        $extension = $file->guessExtension();

        if (! is_string($extension) || $extension === '') {
            throw ValidationException::withMessages(['file' => 'The uploaded file type is not supported.']);
        }

        $visibility = $category->visibility();
        $disk = $visibility === AssetVisibility::Public
            ? (string) config('filesystems.public_disk', 'public')
            : (string) config('filesystems.private_disk', 'local');

        if ($disk === (string) config('filesystems.public_disk', 'public')
            && $visibility === AssetVisibility::Private) {
            throw new \LogicException('Private uploads must use a disk reserved for private files.');
        }

        $directory = ($tenantId === null ? 'shared' : 'tenants/'.$tenantId).'/'.$category->value;
        $key = $directory.'/'.Str::uuid().'.'.$extension;
        $storedKey = $file->storeAs($directory, basename($key), $disk);

        if (! is_string($storedKey)) {
            throw new \RuntimeException('The uploaded file could not be stored.');
        }

        try {
            return DB::transaction(function () use ($tenantId, $disk, $storedKey, $category, $visibility, $file): StoredAsset {
                $asset = StoredAsset::create([
                    'tenant_id' => $tenantId,
                    'uploaded_by' => Auth::id(),
                    'disk' => $disk,
                    'key' => $storedKey,
                    'category' => $category,
                    'visibility' => $visibility,
                    'mime_type' => $file->getMimeType() ?: 'application/octet-stream',
                    'size' => (int) $file->getSize(),
                    'sha256' => $this->sha256($file),
                ]);

                app(AuditTrail::class)->record(
                    action: 'asset.uploaded',
                    subject: $asset,
                    metadata: ['source' => $category->value],
                    tenantId: $tenantId,
                );

                return $asset;
            });
        } catch (Throwable $exception) {
            try {
                Storage::disk($disk)->delete($storedKey);
            } catch (Throwable $cleanupException) {
                report($cleanupException);
            }

            throw $exception;
        }
    }

    private function sha256(UploadedFile $file): string
    {
        $path = $file->getRealPath();
        $hash = is_string($path) ? hash_file('sha256', $path) : false;

        if (! is_string($hash)) {
            throw new \RuntimeException('The uploaded file checksum could not be calculated.');
        }

        return $hash;
    }
}
