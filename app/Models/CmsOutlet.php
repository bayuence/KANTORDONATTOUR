<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class CmsOutlet extends Model
{
    protected $fillable = [
        'name',
        'slug',
        'city',
        'address',
        'phone',
        'operating_hours',
        'maps_url',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
        ];
    }
}
