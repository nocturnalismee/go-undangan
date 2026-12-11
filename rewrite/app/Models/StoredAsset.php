<?php

namespace App\Models;

use App\Enums\AssetVisibility;
use App\Enums\UploadCategory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @property int|null $tenant_id
 * @property int|null $uploaded_by
 * @property string $disk
 * @property string $key
 * @property UploadCategory $category
 * @property AssetVisibility $visibility
 * @property string $mime_type
 * @property int $size
 * @property string $sha256
 */
#[Fillable(['tenant_id', 'uploaded_by', 'disk', 'key', 'category', 'visibility', 'mime_type', 'size', 'sha256'])]
class StoredAsset extends Model
{
    protected function casts(): array
    {
        return [
            'category' => UploadCategory::class,
            'visibility' => AssetVisibility::class,
            'size' => 'integer',
        ];
    }

    /** @return BelongsTo<Tenant, $this> */
    public function tenant(): BelongsTo
    {
        return $this->belongsTo(Tenant::class);
    }

    /** @return BelongsTo<User, $this> */
    public function uploader(): BelongsTo
    {
        return $this->belongsTo(User::class, 'uploaded_by');
    }
}
