<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class CollectionReportExport extends Model
{
    protected $fillable = [
        'user_id',
        'filters',
        'status',
        'file_name',
        'file_path',
        'completed_at',
    ];

    protected $casts = [
        'filters' => 'array',
        'completed_at' => 'datetime',
    ];
}
