<?php

namespace App\Models;

use App\Models\Concerns\UsesPresensiConnection;
use Illuminate\Database\Eloquent\Model;

class FeeSettings extends Model
{
    use UsesPresensiConnection;

    protected $table = 'FeeSettings';

    protected $keyType = 'string';

    public $incrementing = false;

    public $timestamps = false;

    protected $fillable = [
        'id',
        'feeVideo',
        'feeFoto',
        'fypRatePerView',
        'fypMinViews',
        'updatedAt',
    ];

    protected function casts(): array
    {
        return [
            'feeVideo' => 'integer',
            'feeFoto' => 'integer',
            'fypRatePerView' => 'integer',
            'fypMinViews' => 'integer',
        ];
    }
}
