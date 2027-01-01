<?php

namespace App\Models;

use App\Models\Concerns\UsesPresensiConnection;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class PresensiUser extends Model
{
    use UsesPresensiConnection;

    protected $table = 'User';

    protected $keyType = 'string';

    public $incrementing = false;

    const CREATED_AT = 'createdAt';

    const UPDATED_AT = 'updatedAt';

    protected $fillable = [
        'id',
        'name',
        'role',
        'dob',
        'phone',
        'photo',
        'divisionId',
        'createdAt',
        'updatedAt',
    ];

    protected function casts(): array
    {
        return [
            'createdAt' => 'datetime',
        ];
    }

    public function division(): BelongsTo
    {
        return $this->belongsTo(Division::class, 'divisionId', 'id');
    }

    public function schedules(): HasMany
    {
        return $this->hasMany(Schedule::class, 'userId', 'id');
    }

    public function attendances(): HasMany
    {
        return $this->hasMany(Attendance::class, 'userId', 'id');
    }

    public function overtimes(): HasMany
    {
        return $this->hasMany(Overtime::class, 'userId', 'id');
    }

    public function leaveRequests(): HasMany
    {
        return $this->hasMany(LeaveRequest::class, 'userId', 'id');
    }

    public function kontenRecords(): HasMany
    {
        return $this->hasMany(KontenRecord::class, 'userId', 'id');
    }
}
