<?php

use App\Http\Controllers\LocationController;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return view('welcome');
});

Route::get('/location', [LocationController::class, 'index']);
Route::post('/location', [LocationController::class, 'update']);
