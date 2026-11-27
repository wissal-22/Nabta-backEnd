<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\IrrigationLog;
use App\Models\Parcel;
use Carbon\Carbon;

class IrrigationController extends Controller
{
    public function index(Request $request)
    {
        $query = IrrigationLog::with('parcel')->orderBy('date', 'desc');

        if ($request->has('parcel_id')) {
            $query->where('parcel_id', $request->parcel_id);
        }

        $logs = $query->paginate(20);

        return response()->json([
            'status' => 'success',
            'data' => $logs
        ]);
    }

    public function logIrrigation(Request $request)
    {
        $validated = $request->validate([
            'parcel_id' => 'required|exists:parcels,id',
            'date' => 'nullable|date',
            'actual_duration_min' => 'required|integer|min:1',
            'actual_volume_m3' => 'required|numeric|min:0.1',
            'notes' => 'nullable|string',
        ]);

        $parcel = Parcel::findOrFail($validated['parcel_id']);
        $logDate = $validated['date'] ?? Carbon::today()->toDateString();

        // Calculate water saved compared to traditional irrigation (approx 45% more used traditionally)
        $traditionalVolumeM3 = round($validated['actual_volume_m3'] * 1.48, 1);
        $savedM3 = round($traditionalVolumeM3 - $validated['actual_volume_m3'], 1);
        $savingsPercent = round(($savedM3 / $traditionalVolumeM3) * 100, 1);

        $log = IrrigationLog::create([
            'parcel_id' => $parcel->id,
            'date' => $logDate,
            'recommended_irrigate' => true,
            'recommended_duration_min' => $validated['actual_duration_min'],
            'recommended_volume_m3' => $validated['actual_volume_m3'],
            'actual_duration_min' => $validated['actual_duration_min'],
            'actual_volume_m3' => $validated['actual_volume_m3'],
            'water_saved_m3' => $savedM3,
            'savings_percent' => $savingsPercent,
            'status' => 'completed',
            'recommendation_reason' => $validated['notes'] ?? 'Irrigation ciblée exécutée avec succès via Nabta.',
        ]);

        // Update parcel moisture values dynamically to reflect watering
        $newMoisture20 = min(45.0, $parcel->moisture_20cm + 12.5);
        $newMoisture40 = min(50.0, $parcel->moisture_40cm + 8.0);
        $parcel->update([
            'moisture_20cm' => $newMoisture20,
            'moisture_40cm' => $newMoisture40,
            'health_status' => 'Bonne'
        ]);

        return response()->json([
            'status' => 'success',
            'message' => 'Session d\'irrigation enregistrée avec succès',
            'data' => [
                'log' => $log,
                'parcel' => $parcel,
                'water_saved_m3' => $savedM3,
                'savings_percent' => $savingsPercent,
            ]
        ], 201);
    }

    public function stats()
    {
        $allLogs = IrrigationLog::all();
        $totalSavedM3 = $allLogs->sum('water_saved_m3');
        $totalActualM3 = $allLogs->sum('actual_volume_m3');
        $totalTraditionalM3 = $totalActualM3 + $totalSavedM3;
        $globalPercent = $totalTraditionalM3 > 0 ? round(($totalSavedM3 / $totalTraditionalM3) * 100, 1) : 0;

        // Group by month
        $byMonth = IrrigationLog::selectRaw("DATE_FORMAT(date, '%Y-%m') as month, SUM(actual_volume_m3) as used, SUM(water_saved_m3) as saved")
            ->groupBy('month')
            ->orderBy('month', 'asc')
            ->get();

        return response()->json([
            'status' => 'success',
            'data' => [
                'total_saved_m3' => round($totalSavedM3, 1),
                'total_actual_m3' => round($totalActualM3, 1),
                'total_traditional_m3' => round($totalTraditionalM3, 1),
                'global_savings_percent' => $globalPercent,
                'monthly_breakdown' => $byMonth,
            ]
        ]);
    }
}
