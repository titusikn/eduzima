<?php

use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Legacy API entry — mobile app uses routes/mobile-api.php
|--------------------------------------------------------------------------
|
| School mobile REST API: /api/mobile/v1
| Documentation: GET /api/mobile/v1/docs
|
*/

Route::get('/mobile', fn () => response()->json([
    'message' => 'School mobile API is available at /api/mobile/v1',
    'documentation' => url('/api/mobile/v1/docs'),
    'version' => '1.0.0',
]));
