<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class AbuseReport extends Model
{
    protected $fillable = [
        'reported_email_id',
        'reason',
        'details',
        'reporter_contact',
        'reporter_ip',
        'resolved',
    ];

    protected $casts = [
        'resolved' => 'boolean',
    ];
}
