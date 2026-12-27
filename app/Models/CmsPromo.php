<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class CmsPromo extends Model
{
    protected $fillable = [
        'title',
        'code',
        'description',
        'discount_label',
        'start_date',
        'end_date',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'start_date' => 'date',
            'end_date' => 'date',
            'is_active' => 'boolean',
        ];
    }
}
