<?php

use Illuminate\Support\Facades\Route;

Route::redirect('/', '/app');
Route::view('/app', 'app');

// API playground: only available when DEMO_MODE=true (never in production)
if (config('smartstation.demo_mode')) {
    Route::view('/demo', 'demo');
}
