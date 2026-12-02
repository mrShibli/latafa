<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Where an uploaded file was saved. Files without a row predate the record and live on the server.
 *
 * @property int $id
 * @property string $path
 * @property string $disk
 * @property int|null $size
 * @property string|null $mime_type
 * @property int|null $uploaded_by
 */
class StoredFile extends Model
{
    protected $fillable = ['path', 'disk', 'size', 'mime_type', 'uploaded_by'];

    protected function casts(): array
    {
        return ['size' => 'integer'];
    }

    public function uploader(): BelongsTo
    {
        return $this->belongsTo(User::class, 'uploaded_by');
    }
}
