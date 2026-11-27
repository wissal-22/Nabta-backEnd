<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class WeatherAlert extends Model
{
    use HasFactory;

    protected $fillable = [
        'title',
        'title_ar',
        'alert_type',
        'severity',
        'description',
        'description_ar',
        'recommended_action',
        'recommended_action_ar',
        'province',
        'valid_until',
        'sms_sent',
        'whatsapp_sent',
    ];

    protected $casts = [
        'sms_sent' => 'boolean',
        'whatsapp_sent' => 'boolean',
        'valid_until' => 'datetime',
    ];
}
