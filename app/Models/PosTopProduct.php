<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PosTopProduct extends Model
{
    protected $fillable = [
        'pos_outlet_id',
        'period_month',
        'product_name',
        'category',
        'qty_sold',
        'revenue',
    ];

    protected function casts(): array
    {
        return [
            'qty_sold' => 'integer',
            'revenue' => 'float',
        ];
    }

    public function outlet(): BelongsTo
    {
        return $this->belongsTo(PosOutlet::class, 'pos_outlet_id');
    }
}
