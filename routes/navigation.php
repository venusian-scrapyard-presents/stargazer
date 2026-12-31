<?php

use App\Main\Middleware\EnsureOnline;
use Surface\Toolkits\Navigation\ToolkitPageRoute as Route;

// The pages that show what NASA has: the offline page stands in for them with no connection.
Route::middleware([EnsureOnline::class])->group(function (): void {
    Route::get('/', [App\Main\Controllers\HomeController::class, 'index']);
    Route::get('/apod', [App\Main\Controllers\ApodController::class, 'index']);
    Route::get('/neo', [App\Main\Controllers\NearEarthObjectsController::class, 'index']);
    Route::get('/search', [App\Main\Controllers\SearchController::class, 'index']);
    Route::get('/space-weather', [App\Main\Controllers\SpaceWeatherController::class, 'index']);
    Route::get('/earth', [App\Main\Controllers\EarthController::class, 'index']);
});

// Its stars come with the app: they are measured with no connection.
Route::get('/worlds', [App\Main\Controllers\OtherWorldsController::class, 'index']);

// What the user kept is on disk: it opens with no connection.
Route::get('/library', [App\Main\Controllers\LibraryController::class, 'index']);

Route::get('/settings', [App\Main\Controllers\SettingsController::class, 'index']);
Route::get('/settings/api-key', [App\Main\Controllers\SettingsController::class, 'apiKey']);
Route::get('/settings/timezone', [App\Main\Controllers\SettingsController::class, 'timezone']);
Route::get('/settings/stored-data', [App\Main\Controllers\SettingsController::class, 'storedData']);
Route::get('/settings/credits', [App\Main\Controllers\SettingsController::class, 'credits']);
