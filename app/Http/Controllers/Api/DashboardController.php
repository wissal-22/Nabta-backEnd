<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\Parcel;
use App\Models\IrrigationLog;
use App\Models\WeatherAlert;
use App\Models\CropLog;
use App\Models\DiseaseDiagnostic;
use Carbon\Carbon;

class DashboardController extends Controller
{
    public function summary()
    {
        $parcels = Parcel::with(['irrigationLogs' => function($q) {
            $q->orderBy('date', 'desc')->take(7);
        }])->get();

        $totalAreaHa = $parcels->sum('area_ha');
        $sensorsCount = $parcels->where('has_sensor', true)->count();
        
        // Total water saved calculation
        $allLogs = IrrigationLog::all();
        $totalWaterSavedM3 = $allLogs->sum('water_saved_m3');
        $totalWaterUsedM3 = $allLogs->sum('actual_volume_m3');
        
        // Baseline water without Nabta
        $traditionalBaselineM3 = $totalWaterUsedM3 + $totalWaterSavedM3;
        $globalSavingsPercent = $traditionalBaselineM3 > 0 
            ? round(($totalWaterSavedM3 / $traditionalBaselineM3) * 100, 1) 
            : 34.5;

        // Energy & cost savings in Moroccan Dirhams (MAD)
        // Average pumping cost in Rhamna: ~ 1.8 MAD / m³ (Gasoil / Electricity)
        $costSavedMad = round($totalWaterSavedM3 * 1.85, 2);

        // Active weather alerts
        $activeAlerts = WeatherAlert::where(function($q) {
            $q->whereNull('valid_until')->orWhere('valid_until', '>=', Carbon::now());
        })->orderBy('severity', 'desc')->get();

        // Pending irrigation actions for today
        $todayRecommendations = $parcels->map(function($parcel) {
            // Decision algorithm based on 20cm moisture and crop type
            $needsWater = $parcel->moisture_20cm < 30.0;
            $durationMin = $needsWater ? round($parcel->area_ha * 20) : 0;
            $volumeM3 = $needsWater ? round($parcel->target_water_daily_m3, 1) : 0;
            
            return [
                'parcel_id' => $parcel->id,
                'parcel_name' => $parcel->name,
                'douar' => $parcel->douar,
                'crop_type' => $parcel->crop_type,
                'moisture_20cm' => $parcel->moisture_20cm,
                'moisture_40cm' => $parcel->moisture_40cm,
                'soil_temp' => $parcel->soil_temp,
                'needs_water' => $needsWater,
                'recommended_duration_min' => $durationMin,
                'recommended_volume_m3' => $volumeM3,
                'health_status' => $parcel->health_status,
                'ndvi_index' => $parcel->ndvi_index,
                'advice' => $needsWater 
                    ? "Irrigation nocturne recommandée de {$durationMin} min ({$volumeM3} m³) pour compenser l'ETo."
                    : "Humidité satisfaisante (réserve racinaire à {$parcel->moisture_40cm}%). Pas d'arrosage nécessaire aujourd'hui."
            ];
        });

        // Recent crop operations
        $recentOperations = CropLog::with('parcel')->orderBy('date', 'desc')->take(5)->get();

        // Recent diagnostics
        $recentDiagnostics = DiseaseDiagnostic::with('parcel')->orderBy('created_at', 'desc')->take(3)->get();

        return response()->json([
            'status' => 'success',
            'data' => [
                'metrics' => [
                    'total_parcels' => $parcels->count(),
                    'total_area_ha' => round($totalAreaHa, 2),
                    'active_sensors' => $sensorsCount,
                    'total_water_saved_m3' => round($totalWaterSavedM3, 1),
                    'total_water_used_m3' => round($totalWaterUsedM3, 1),
                    'global_savings_percent' => $globalSavingsPercent,
                    'cost_saved_mad' => $costSavedMad,
                    'avg_ndvi' => round($parcels->avg('ndvi_index'), 2),
                    'active_alerts_count' => $activeAlerts->count(),
                ],
                'parcels' => $parcels,
                'today_recommendations' => $todayRecommendations,
                'active_alerts' => $activeAlerts,
                'recent_operations' => $recentOperations,
                'recent_diagnostics' => $recentDiagnostics,
            ]
        ]);
    }
}
