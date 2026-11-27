<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\AgriculturalAdvice;

class AdviceController extends Controller
{
    public function index(Request $request)
    {
        $query = AgriculturalAdvice::orderBy('priority', 'asc');

        if ($request->has('category') && $request->category !== 'all') {
            $query->where('category', $request->category);
        }

        $advices = $query->get();

        return response()->json([
            'status' => 'success',
            'data' => $advices
        ]);
    }
}
