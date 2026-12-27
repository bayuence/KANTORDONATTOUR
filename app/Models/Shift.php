<?php

namespace App\Models;

use App\Models\Concerns\UsesPresensiConnection;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Shift extends Model
{
    use UsesPresensiConnection;

    protected $table = 'Shift';

    protected $keyType = 'string';

    public $incrementing = false;

    public $timestamps = false;

    protected $fillable = [
        'id',
        'name',
        'description',
        'checkInTime',
        'checkOutTime',
        'divisionId',
        'locationId',
    ];

    public function division(): BelongsTo
    {
        return $this->belongsTo(Division::class, 'divisionId', 'id');
    }

    public function location(): BelongsTo
    {
        return $this->belongsTo(Location::class, 'locationId', 'id');
    }

    public function schedules(): HasMany
    {
        return $this->hasMany(Schedule::class, 'shiftId', 'id');
    }
}
