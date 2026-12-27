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

    public function getTimestampAttribute($value): ?\Illuminate\Support\Carbon
    {
        if ($value === null || $value === '') {
            return null;
        }

        if ($value instanceof \Carbon\CarbonInterface) {
            return \Illuminate\Support\Carbon::instance($value)->setTimezone('UTC');
        }

        return \Illuminate\Support\Carbon::parse((string) $value, 'UTC');
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(PresensiUser::class, 'userId', 'id');
    }
}
