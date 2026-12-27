<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class OfficeFolder extends Model
{
    protected $fillable = [
        'parent_id',
        'name',
        'slug',
        'division',
        'description',
        'created_by',
    ];

    public function parent(): BelongsTo
    {
        return $this->belongsTo(OfficeFolder::class, 'parent_id');
    }

    public function children(): HasMany
    {
        return $this->hasMany(OfficeFolder::class, 'parent_id')->orderBy('name');
    }

    public function files(): HasMany
    {
        return $this->hasMany(OfficeFile::class, 'folder_id')->latest();
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(Admin::class, 'created_by');
    }
}
