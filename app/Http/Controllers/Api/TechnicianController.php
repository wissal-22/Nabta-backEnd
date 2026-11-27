<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\TechnicianMessage;
use Carbon\Carbon;

class TechnicianController extends Controller
{
    public function index()
    {
        $messages = TechnicianMessage::orderBy('created_at', 'desc')->get();

        return response()->json([
            'status' => 'success',
            'data' => $messages
        ]);
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'farmer_name' => 'required|string|max:255',
            'farmer_phone' => 'nullable|string|max:50',
            'douar' => 'nullable|string|max:100',
            'message' => 'required|string',
        ]);

        $message = TechnicianMessage::create($validated);

        return response()->json([
            'status' => 'success',
            'message' => 'Votre message a été transmis aux conseillers agricoles de l\'ONCA Rhamna.',
            'data' => $message
        ], 201);
    }

    public function reply(Request $request, $id)
    {
        $validated = $request->validate([
            'reply' => 'required|string',
            'technician_name' => 'required|string|max:255',
        ]);

        $message = TechnicianMessage::findOrFail($id);
        $message->update([
            'reply' => $validated['reply'],
            'technician_name' => $validated['technician_name'],
            'status' => 'answered',
        ]);

        return response()->json([
            'status' => 'success',
            'message' => 'Réponse envoyée à l\'agriculteur',
            'data' => $message
        ]);
    }
}
