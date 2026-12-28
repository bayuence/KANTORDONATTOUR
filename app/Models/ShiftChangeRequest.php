<?php

namespace App\Models;

use App\Models\Concerns\UsesPresensiConnection;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ShiftChangeRequest extends Model
{
    use UsesPresensiConnection;

    protected $table = 'ShiftChangeRequest';

    protected $keyType = 'string';

    public $incrementing = false;

    public $timestamps = false;

    protected $fillable = [
        'id',
        'userId',
        'currentShiftId',
        'newShiftId',
        'requestDate',
        'reason',
        'status',
        'adminNote',
        'createdAt',
        'updatedAt',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(PresensiUser::class, 'userId', 'id');
    }

    public function currentShift(): BelongsTo
    {
        return $this->belongsTo(Shift::class, 'currentShiftId', 'id');
    }

    public function newShift(): BelongsTo
    {
        return $this->belongsTo(Shift::class, 'newShiftId', 'id');
    }
}
