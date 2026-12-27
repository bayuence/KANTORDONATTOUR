<?php

namespace App\Models;

use App\Models\Concerns\UsesPresensiConnection;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Division extends Model
{
    use UsesPresensiConnection;

    protected $table = 'Division';

    protected $keyType = 'string';

    public $incrementing = false;

    public $timestamps = false;

    protected $fillable = [
        'id',
        'name',
    ];

    public function users(): HasMany
    {
        return $this->hasMany(PresensiUser::class, 'divisionId', 'id');
    }

    public function shifts(): HasMany
    {
        return $this->hasMany(Shift::class, 'divisionId', 'id');
    }
}
