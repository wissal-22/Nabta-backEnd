<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\WeatherAlert;
use Carbon\Carbon;

class WeatherController extends Controller
{
    /**
     * Agro-weather data for Province des Rhamna (Ben Guerir / Skhour Rhamna)
     * Coordinates: 32.238° N, -7.954° W
     */
    public function currentAndForecast()
    {
        // Realistically modeled agrometeorological data for Rhamna
        $current = [
            'station' => 'Ben Guerir Agrométrix (Rhamna)',
            'province' => 'Rhamna',
            'latitude' => 32.238,
            'longitude' => -7.954,
            'temperature' => 31.4, // °C
            'feels_like' => 33.0,
            'temp_min' => 19.2,
            'temp_max' => 38.5,
            'humidity' => 24, // % (very dry, typical of Chergui)
            'wind_speed_kmh' => 28.5,
            'wind_direction' => 'Est-Nord-Est (Chergui)',
            'wind_gusts_kmh' => 45.0,
            'rain_probability' => 0, // %
            'eto_mm_day' => 6.8, // FAO Penman-Monteith Evapotranspiration
            'solar_radiation_mj' => 22.4,
            'uv_index' => 8,
            'soil_temp_10cm' => 27.2,
            'condition' => 'Ensoleillé & Sec (Chergui)',
            'icon' => 'sun',
            'updated_at' => Carbon::now()->toIso8601String(),
        ];

        // 7-day forecast
        $forecast = [];
        $days = ['Aujourd\'hui', 'Demain', 'Jeudi', 'Vendredi', 'Samedi', 'Dimanche', 'Lundi'];
        $tempsMax = [38, 39, 36, 32, 30, 29, 31];
        $tempsMin = [19, 21, 20, 18, 16, 15, 17];
        $etos = [6.8, 7.2, 6.4, 5.2, 4.8, 4.6, 5.0];
        $conditions = [
            'Très chaud (Chergui)',
            'Pic de chaleur & Vent sec',
            'Baisse progressive',
            'Ensoleillé doux',
            'Nuageux avec éclaircies',
            'Beau temps modéré',
            'Ensoleillé'
        ];

        for ($i = 0; $i < 7; $i++) {
            $forecast[] = [
                'day' => $days[$i],
                'date' => Carbon::now()->addDays($i)->format('d/m/Y'),
                'temp_max' => $tempsMax[$i],
                'temp_min' => $tempsMin[$i],
                'humidity' => ($i < 2) ? 22 : rand(35, 55),
                'wind_kmh' => ($i < 2) ? 35 : rand(12, 20),
                'eto_mm' => $etos[$i],
                'rain_mm' => ($i === 4) ? 2.5 : 0.0,
                'condition' => $conditions[$i],
                'irrigation_risk' => ($i < 2) ? 'Élevé (Arroser de nuit)' : 'Modéré',
            ];
        }

        return response()->json([
            'status' => 'success',
            'data' => [
                'current' => $current,
                'forecast' => $forecast,
                'agro_guidance' => [
                    'warning' => 'Vent de Chergui actif aujourd\'hui et demain. Éviter toute aspersion de jour pour éliminer les pertes par dérive et évaporation.',
                    'recommended_window' => 'Fenêtre d\'irrigation nocturne : 22h00 à 05h30.',
                ]
            ]
        ]);
    }

    public function alerts()
    {
        $alerts = WeatherAlert::orderBy('created_at', 'desc')->get();

        return response()->json([
            'status' => 'success',
            'data' => $alerts
        ]);
    }

    public function sendSimulation(Request $request)
    {
        $validated = $request->validate([
            'alert_id' => 'required|exists:weather_alerts,id',
            'channel' => 'required|in:sms,whatsapp,both',
            'douar' => 'nullable|string',
        ]);

        $alert = WeatherAlert::findOrFail($validated['alert_id']);

        if ($validated['channel'] === 'sms' || $validated['channel'] === 'both') {
            $alert->sms_sent = true;
        }
        if ($validated['channel'] === 'whatsapp' || $validated['channel'] === 'both') {
            $alert->whatsapp_sent = true;
        }
        $alert->save();

        $recipientsCount = match ($validated['douar']) {
            'Skhour Rhamna' => 142,
            'Ben Guerir' => 280,
            'Bouchane' => 95,
            'Labrikiyne' => 64,
            default => 580 // All Rhamna farmers
        };

        return response()->json([
            'status' => 'success',
            'message' => "Alerte diffusée avec succès via {$validated['channel']} à {$recipientsCount} agriculteurs de la zone.",
            'data' => [
                'alert' => $alert,
                'channel' => $validated['channel'],
                'recipients_count' => $recipientsCount,
                'sent_at' => Carbon::now()->toDateTimeString(),
            ]
        ]);
    }
}
