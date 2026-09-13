<?php

use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\PatientController;
use App\Http\Controllers\Api\LabTestController;
use Illuminate\Support\Facades\Route;

Route::post('login', [AuthController::class, 'login']);

Route::middleware('auth:sanctum')->group(function () {
    Route::delete('logout', [AuthController::class, 'logout']);
    Route::get('me',        [AuthController::class, 'me']);
    
    // Patient search endpoint for Select2
    Route::get('v1/patient', [PatientController::class, 'search']);
    
    // Lab test search endpoint for Select2
    Route::get('v1/lab-tests', [LabTestController::class, 'search']);
});
