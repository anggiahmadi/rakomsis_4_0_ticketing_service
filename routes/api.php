<?php

use App\Http\Controllers\ProblemController;
use App\Http\Controllers\TicketingController;
use Illuminate\Support\Facades\Route;

// P
Route::controller(ProblemController::class)->group(function () {
    Route::get('problems', 'index')->middleware('auth.access');
    Route::get('problems/{id}', 'show')->middleware('auth.access');
    Route::get('problems-get-code', 'getCode')->middleware('auth.access');
    Route::get('problems-get-by-code', 'getByCode')->middleware('auth.access');
    Route::get('datatables/problems', 'datatables')->middleware('auth.access');
    Route::post('problems', 'store')->middleware('auth.access');
    Route::put('problems/{id}', 'update')->middleware('auth.access');
    Route::put('problems/{id}/restore', 'restore')->middleware('auth.access');
    Route::delete('problems/{id}', 'destroy')->middleware('auth.access');
});


// T
Route::controller(TicketingController::class)->group(function () {
    Route::get('ticketings', 'index')->middleware('auth.access');
    Route::get('ticketings/{id}', 'show')->middleware('auth.access');
    Route::get('ticketings-get-code', 'getCode')->middleware('auth.access');
    Route::get('ticketings-get-by-code', 'getByCode')->middleware('auth.access');
    Route::get('datatables/ticketings', 'datatables')->middleware('auth.access');
    Route::post('ticketings', 'store')->middleware('auth.access');
    Route::put('ticketings/{id}', 'update')->middleware('auth.access');
    Route::put('ticketings/{id}/restore', 'restore')->middleware('auth.access');
    Route::put('ticketings/{id}/rating', 'rating')->middleware('auth.access');
    Route::delete('ticketings/{id}', 'destroy')->middleware('auth.access');
});
