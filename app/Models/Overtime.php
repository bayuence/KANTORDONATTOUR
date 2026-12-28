<?php

namespace App\Models;

use App\Models\Concerns\UsesPresensiConnection;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Overtime extends Model
{
    use UsesPresensiConnection;

    protected $table = 'Overtime';

    protected $keyType = 'string';

    public $incrementing = false;

    public $timestamps = false;

    protected $fillable = [
        'id',
        'userId',
        'date',
        'note',
        'status',
        'durationMinutes',
        'checkOutTime',
        'shiftCheckOut',
        'createdAt',
    ];

    protected function casts(): array
    {
        return [
            'durationMinutes' => 'integer',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(PresensiUser::class, 'userId', 'id');
    }
}
