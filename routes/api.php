<?php

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Route;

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
