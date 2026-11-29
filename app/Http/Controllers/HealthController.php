<?php

namespace App\Http\Controllers;

use App\Support\ApiProblem;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Throwable;

class HealthController extends Controller
{
    public function health(): JsonResponse
    {
        return response()->json(['status' => 'up']);
    }

    public function ready(): JsonResponse
    {
        try {
            DB::connection()->getPdo();
            Cache::store('redis')->put('_ready_probe', 1, 5);
        } catch (Throwable $e) {
            return ApiProblem::make(503, 'Service unavailable.');
        }

        return response()->json(['status' => 'ok']);
    }
}
