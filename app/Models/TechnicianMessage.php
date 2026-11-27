<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class TechnicianMessage extends Model
{
    use HasFactory;

    protected $fillable = [
        'farmer_name',
        'farmer_phone',
        'douar',
        'message',
        'reply',
        'technician_name',
        'status',
    ];
}
