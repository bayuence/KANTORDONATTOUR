<?php

namespace App\Models;

use App\Models\Concerns\UsesPresensiConnection;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class KontenRecord extends Model
{
    use UsesPresensiConnection;

    protected $table = 'KontenRecord';

    protected $keyType = 'string';

    public $incrementing = false;

    public $timestamps = false;

    protected $fillable = [
        'id',
        'userId',
        'tanggal',
        'platform',
        'jenis',
        'link',
        'feeKonten',
        'isFyp',
        'views',
        'feeFyp',
        'totalFee',
        'catatan',
        'createdAt',
    ];

    protected function casts(): array
    {
        return [
            'feeKonten' => 'integer',
            'isFyp' => 'boolean',
            'views' => 'integer',
            'feeFyp' => 'integer',
            'totalFee' => 'integer',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(PresensiUser::class, 'userId', 'id');
    }
}
