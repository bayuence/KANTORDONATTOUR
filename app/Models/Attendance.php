<?php

namespace App\Models;

use App\Models\Concerns\UsesPresensiConnection;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Attendance extends Model
{
    use UsesPresensiConnection;

    protected $table = 'Attendance';

    protected $keyType = 'string';

    public $incrementing = false;

    public $timestamps = false;

    protected $fillable = [
        'id',
        'userId',
        'type',
        'location',
        'photo',
        'timestamp',
    ];

    protected function casts(): array
    {
        return [
            'timestamp' => 'datetime',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(PresensiUser::class, 'userId', 'id');
    }
}
