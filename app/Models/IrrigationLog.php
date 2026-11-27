<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class IrrigationLog extends Model
{
    use HasFactory;

    protected $fillable = [
        'parcel_id',
        'date',
        'recommended_irrigate',
        'recommended_duration_min',
        'recommended_volume_m3',
        'actual_duration_min',
        'actual_volume_m3',
        'water_saved_m3',
        'savings_percent',
        'status',
        'recommendation_reason',
    ];

    protected $casts = [
        'recommended_irrigate' => 'boolean',
        'recommended_duration_min' => 'integer',
        'recommended_volume_m3' => 'float',
        'actual_duration_min' => 'integer',
        'actual_volume_m3' => 'float',
        'water_saved_m3' => 'float',
        'savings_percent' => 'float',
    ];

    public function parcel()
    {
        return $this->belongsTo(Parcel::class);
    }
}
