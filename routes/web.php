<?php

use App\Http\Controllers\CatalogController;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return view('welcome');
});

Route::get('/s/{seller:slug}', [CatalogController::class, 'show'])->name('catalog.show');

Route::post('/s/{seller:slug}/order', [\App\Http\Controllers\OrderController::class, 'store'])
    ->middleware('throttle:10,1')
    ->name('order.store');

Route::get('/s/{seller:slug}/order/{order}', [\App\Http\Controllers\OrderController::class, 'done'])
    ->middleware('signed')
    ->name('order.done');

Route::get('/track/{order:tracking_code}', [\App\Http\Controllers\OrderController::class, 'track'])
    ->middleware('throttle:30,1')
    ->name('order.track');
