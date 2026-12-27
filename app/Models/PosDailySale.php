<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PosDailySale extends Model
{
    protected $fillable = [
        'pos_outlet_id',
        'sale_date',
        'gross_revenue',
        'net_revenue',
        'transaction_count',
        'average_basket',
        'cash_total',
        'non_cash_total',
        'notes',
        'source',
    ];

    protected function casts(): array
    {
        return [
            'sale_date' => 'date',
            'gross_revenue' => 'float',
            'net_revenue' => 'float',
            'transaction_count' => 'integer',
            'average_basket' => 'float',
            'cash_total' => 'float',
            'non_cash_total' => 'float',
        ];
    }

    public function outlet(): BelongsTo
    {
        return $this->belongsTo(PosOutlet::class, 'pos_outlet_id');
    }
}
