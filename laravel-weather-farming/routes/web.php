<?php

use App\Http\Controllers\WeatherController;
use Illuminate\Support\Facades\Route;

Route::get('/', [WeatherController::class, 'index'])->name('weather.index');
Route::post('/weather/lookup', [WeatherController::class, 'lookup'])->name('weather.lookup');
Route::post('/weather/gps', [WeatherController::class, 'gpsLookup'])->name('weather.gps');
