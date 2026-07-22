<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Division;
use App\Models\Setting;
use App\Services\GroqService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class AiController extends Controller
{
    public function suggest(Request $request): JsonResponse
    {
        $request->validate([
            'description' => 'required|string|min:10',
        ]);

        if (! Setting::get('ai_features_enabled', true)) {
            return response()->json([
                'success' => false,
                'message' => 'AI features are currently disabled.',
            ], 503);
        }

        $divisions = Division::with('categories')->where('is_active', true)->get();

        $suggestion = app(GroqService::class)->suggest($request->description, $divisions);

        return response()->json([
            'success' => true,
            'data' => $suggestion,
        ]);
    }
}
