<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class KantorReport extends Model
{
    protected $table = 'kantor_reports';

    protected $fillable = [
        'category',
        'report_type',
        'title',
        'period_label',
        'notes',
        'payload',
        'status',
        'reported_by',
        'received_by',
        'received_at',
        'receipt_note',
    ];

    protected $casts = [
        'payload' => 'array',
        'received_at' => 'datetime',
    ];
}
