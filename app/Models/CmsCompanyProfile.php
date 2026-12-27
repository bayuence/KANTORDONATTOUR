<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class CmsCompanyProfile extends Model
{
    protected $fillable = [
        'company_name',
        'tagline',
        'about',
        'vision',
        'mission',
        'email',
        'phone',
        'whatsapp',
        'address',
        'instagram',
        'tiktok',
        'website_url',
        'is_maintenance',
    ];

    protected function casts(): array
    {
        return [
            'is_maintenance' => 'boolean',
        ];
    }
}
