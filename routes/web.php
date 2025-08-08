<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\PowerBIController;

Route::get('/', function () {
    return view('welcome');
});


Route::get('/powerbi', [PowerBIController::class, 'show'])->name('powerbi');
Route::middleware(['auth'])->group(function () {
    // Route::get('/powerbi', [PowerBIController::class, 'show'])->name('powerbi');
});