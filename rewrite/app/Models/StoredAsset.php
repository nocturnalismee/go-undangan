<?php

namespace App\Models;

use App\Enums\AssetVisibility;
use App\Enums\UploadCategory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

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

    public function tenant(): BelongsTo
    {
        return $this->belongsTo(Tenant::class);
    }

    public function uploader(): BelongsTo
    {
        return $this->belongsTo(User::class, 'uploaded_by');
    }
}
