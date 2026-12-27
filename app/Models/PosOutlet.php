<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class PosOutlet extends Model
{
    protected $fillable = [
        'code',
        'name',
        'city',
        'address',
        'daily_target',
        'monthly_target',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'daily_target' => 'float',
            'monthly_target' => 'float',
            'is_active' => 'boolean',
        ];
    }

    public function dailySales(): HasMany
    {
        return $this->hasMany(PosDailySale::class);
    }

    public function topProducts(): HasMany
    {
        return $this->hasMany(PosTopProduct::class);
    }
}
