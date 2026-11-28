<?php

use App\Main\Middleware\EnsureOnline;
use Surface\Toolkits\Navigation\ToolkitPageRoute as Route;

// The pages that show what NASA has: the offline page stands in for them with no connection.
Route::middleware([EnsureOnline::class])->group(function (): void {
    Route::get('/', [App\Main\Controllers\StargazerHomeController::class, 'index']);
    Route::get('/apod', [App\Main\Controllers\ApodController::class, 'index']);
    Route::get('/dscovr', [App\Main\Controllers\DSCOVRController::class, 'index']);
    Route::get('/neo', [App\Main\Controllers\NearEarthObjectsController::class, 'index']);
    Route::get('/search', [App\Main\Controllers\SearchController::class, 'index']);
});

// What the user kept is on disk: it opens with no connection.
Route::get('/library', [App\Main\Controllers\LibraryController::class, 'index']);

Route::get('/settings', [App\Main\Controllers\SettingsController::class, 'index']);
Route::get('/settings/api-key', [App\Main\Controllers\SettingsController::class, 'apiKey']);
Route::get('/settings/timezone', [App\Main\Controllers\SettingsController::class, 'timezone']);
Route::get('/settings/credits', [App\Main\Controllers\SettingsController::class, 'credits']);
