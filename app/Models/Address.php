<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Address extends Model
{
    protected $fillable = [
        'upload_session_id',
        'original_address',
        'geocoded_address',
        'lat',
        'lng',
        'zip4',
        'timezone',
        'accuracy_type',
        'status',
        'error_message',
    ];

    protected $casts = [
        'lat' => 'decimal:8',
        'lng' => 'decimal:8',
        'status' => 'string',
    ];
}
