<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Parcel extends Model
{
    use HasFactory;

    protected $fillable = [
        'name',
        'douar',
        'crop_type',
        'area_ha',
        'soil_type',
        'irrigation_system',
        'planting_date',
        'has_sensor',
        'sensor_id',
        'moisture_20cm',
        'moisture_40cm',
        'soil_temp',
        'ndvi_index',
        'health_status',
        'target_water_daily_m3',
        'notes',
    ];

    protected $casts = [
        'area_ha' => 'float',
        'has_sensor' => 'boolean',
        'moisture_20cm' => 'float',
        'moisture_40cm' => 'float',
        'soil_temp' => 'float',
        'ndvi_index' => 'float',
        'target_water_daily_m3' => 'float',
    ];

    public function irrigationLogs()
    {
        return $this->hasMany(IrrigationLog::class);
    }

    public function cropLogs()
    {
        return $this->hasMany(CropLog::class);
    }

    public function diseaseDiagnostics()
    {
        return $this->hasMany(DiseaseDiagnostic::class);
    }
}
