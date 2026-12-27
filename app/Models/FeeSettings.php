<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class FeeSettings extends Model
{
    protected $connection = 'pgsql';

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
