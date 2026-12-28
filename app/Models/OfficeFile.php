<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class OfficeFile extends Model
{
    protected $fillable = [
        'folder_id',
        'original_name',
        'stored_name',
        'storage_path',
        'mime_type',
        'extension',
        'size_bytes',
        'uploaded_by',
        'download_count',
    ];

    protected function casts(): array
    {
        return [
            'size_bytes' => 'integer',
            'download_count' => 'integer',
        ];
    }

    public function folder(): BelongsTo
    {
        return $this->belongsTo(OfficeFolder::class, 'folder_id');
    }

    public function uploader(): BelongsTo
    {
        return $this->belongsTo(Admin::class, 'uploaded_by');
    }

    public function logs(): HasMany
    {
        return $this->hasMany(OfficeFileLog::class, 'file_id')->latest('created_at');
    }

    public function formattedSize(): string
    {
        $bytes = $this->size_bytes;
        if ($bytes >= 1048576) {
            return number_format($bytes / 1048576, 2) . ' MB';
        }
        if ($bytes >= 1024) {
            return number_format($bytes / 1024, 1) . ' KB';
        }

        return $bytes . ' B';
    }

    public function isPreviewableImage(): bool
    {
        return in_array(strtolower((string) $this->extension), ['jpg', 'jpeg', 'png', 'gif', 'webp', 'svg'], true);
    }

    public function isPdf(): bool
    {
        return strtolower((string) $this->extension) === 'pdf';
    }

    public function isHtml(): bool
    {
        return in_array(strtolower((string) $this->extension), ['html', 'htm'], true);
    }

    public function isPreviewable(): bool
    {
        return $this->isPreviewableImage() || $this->isPdf() || $this->isHtml();
    }
}
