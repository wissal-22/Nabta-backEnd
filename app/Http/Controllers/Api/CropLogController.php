<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\CropLog;
use Carbon\Carbon;

class CropLogController extends Controller
{
    public function index(Request $request)
    {
        $query = CropLog::with('parcel')->orderBy('date', 'desc');

        if ($request->has('parcel_id')) {
            $query->where('parcel_id', $request->parcel_id);
        }

        if ($request->has('operation_type') && $request->operation_type !== 'all') {
            $query->where('operation_type', $request->operation_type);
        }

        $logs = $query->get();

        return response()->json([
            'status' => 'success',
            'data' => $logs
        ]);
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'parcel_id' => 'required|exists:parcels,id',
            'date' => 'required|date',
            'operation_type' => 'required|string',
            'title' => 'required|string|max:255',
            'product_used' => 'nullable|string|max:255',
            'dosage' => 'nullable|string|max:100',
            'observations' => 'nullable|string',
            'technician_verified' => 'boolean',
        ]);

        $log = CropLog::create($validated);
        $log->load('parcel');

        return response()->json([
            'status' => 'success',
            'message' => 'Opération enregistrée dans le carnet de culture',
            'data' => $log
        ], 201);
    }

    public function destroy($id)
    {
        $log = CropLog::findOrFail($id);
        $log->delete();

        return response()->json([
            'status' => 'success',
            'message' => 'Entrée supprimée'
        ]);
    }
}
