<?php

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Api\DashboardController;
use App\Http\Controllers\Api\ParcelController;
use App\Http\Controllers\Api\IrrigationController;
use App\Http\Controllers\Api\WeatherController;
use App\Http\Controllers\Api\CropLogController;
use App\Http\Controllers\Api\DiagnosticController;
use App\Http\Controllers\Api\AdviceController;
use App\Http\Controllers\Api\TechnicianController;
use App\Http\Controllers\Api\ReportController;

use Illuminate\Support\Facades\Hash;
use App\Models\User;

/*
|--------------------------------------------------------------------------
| Nabta Smart Agriculture API Routes
| Region: Province des Rhamna (Ben Guerir)
|--------------------------------------------------------------------------
*/

Route::get('/hello', function () {
    return response()->json([
        'app' => 'Nabta Smart Agriculture API',
        'region' => 'Province des Rhamna',
        'version' => '1.0.0',
        'status' => 'operational'
    ]);
});

// Authentication & Demo Profiles
Route::get('/auth/demo-users', function () {
    $users = User::select('id', 'name', 'email', 'role', 'phone', 'douar', 'cin', 'avatar')->get();
    return response()->json(['success' => true, 'data' => $users]);
});

Route::post('/auth/login', function (Request $request) {
    $validated = $request->validate([
        'role' => 'sometimes|required|in:agriculteur,conseiller,chercheur,admin',
    ]);
    $requestedRole = $validated['role'] ?? null;
    $identifier = trim($request->input('identifier') ?? $request->input('email') ?? '');
    $password = $request->input('password', '');

    if (empty($identifier)) {
        return response()->json([
            'success' => false,
            'message' => 'Veuillez saisir votre email, téléphone ou numéro CIN.'
        ], 422);
    }

    $user = User::where('email', $identifier)
        ->orWhere('phone', $identifier)
        ->orWhere('cin', $identifier)
        ->first();

    // Fallback: match by role if user clicked role button directly
    if (!$user && in_array(strtolower($identifier), ['agriculteur', 'conseiller', 'chercheur'])) {
        $user = User::where('role', strtolower($identifier))->first();
    }

    if (!$user) {
        return response()->json([
            'success' => false,
            'message' => 'Identifiant introuvable. Utilisez les comptes démo ci-dessous ou vérifiez votre saisie.'
        ], 404);
    }

    if ($requestedRole !== null && $user->role !== $requestedRole) {
        return response()->json([
            'success' => false,
            'message' => 'Le rôle sélectionné ne correspond pas à ce compte.'
        ], 403);
    }

    // Allow password check or master demo password
    if ($password !== 'nabta2026' && !Hash::check($password, $user->password) && $password !== 'password123') {
        return response()->json([
            'success' => false,
            'message' => 'Mot de passe incorrect (Le mot de passe de démonstration est "nabta2026").'
        ], 401);
    }

    return response()->json([
        'success' => true,
        'message' => 'Connexion réussie',
        'data' => [
            'id' => $user->id,
            'name' => $user->name,
            'email' => $user->email,
            'role' => $user->role,
            'phone' => $user->phone,
            'douar' => $user->douar,
            'cin' => $user->cin,
            'avatar' => $user->avatar,
            'token' => 'nabta_token_' . bin2hex(random_bytes(16)),
        ]
    ]);
});

// Dashboard
Route::get('/dashboard/summary', [DashboardController::class, 'summary']);

// Parcels
Route::apiResource('parcels', ParcelController::class);
Route::get('/parcels/{id}/recommendation', [ParcelController::class, 'recommendation']);

// Irrigation
Route::get('/irrigation/logs', [IrrigationController::class, 'index']);
Route::post('/irrigation/logs', [IrrigationController::class, 'logIrrigation']);
Route::get('/irrigation/stats', [IrrigationController::class, 'stats']);

// Weather & Alerts
Route::get('/weather/forecast', [WeatherController::class, 'currentAndForecast']);
Route::get('/weather/alerts', [WeatherController::class, 'alerts']);
Route::post('/weather/alerts/send-simulation', [WeatherController::class, 'sendSimulation']);

// Crop Log (Carnet de culture)
Route::get('/crop-logs', [CropLogController::class, 'index']);
Route::post('/crop-logs', [CropLogController::class, 'store']);
Route::delete('/crop-logs/{id}', [CropLogController::class, 'destroy']);

// AI Plant Doctor & Disease Diagnostic
Route::get('/diagnostics', [DiagnosticController::class, 'index']);
Route::post('/diagnostics', [DiagnosticController::class, 'diagnose']);

// Agricultural Advices (ONCA / INRA / UM6P)
Route::get('/advices', [AdviceController::class, 'index']);

// Technician Messages & Farmer Community
Route::get('/technicians/messages', [TechnicianController::class, 'index']);
Route::post('/technicians/messages', [TechnicianController::class, 'store']);
Route::post('/technicians/messages/{id}/reply', [TechnicianController::class, 'reply']);

// Reports & Water Savings Export
Route::get('/reports/sustainability', [ReportController::class, 'generate']);
