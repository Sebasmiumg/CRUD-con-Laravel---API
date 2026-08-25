<?php

use App\Http\Controllers\Api\V1\PrintJobController;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Route;
use Laravel\Passport\Http\Middleware\CheckToken;

Route::get('/v1/health', function () {
    try {
        DB::connection('mongodb')->command(['ping' => 1]);

        return response()->json([
            'status' => 'ok',
            'service' => config('app.name'),
            'database' => 'connected',
        ]);
    } catch (Throwable) {
        return response()->json([
            'status' => 'error',
            'service' => config('app.name'),
            'database' => 'unavailable',
        ], 503);
    }
});

Route::middleware(['auth:api', CheckToken::using('print-jobs:read')])
    ->apiResource('/v1/print-jobs', PrintJobController::class)
    ->only(['index', 'show']);

Route::middleware(['auth:api', CheckToken::using('print-jobs:write')])
    ->apiResource('/v1/print-jobs', PrintJobController::class)
    ->only(['store', 'update', 'destroy']);
