<?php

use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\CarrierController;
use App\Http\Controllers\Api\DashboardController;
use App\Http\Controllers\Api\ExceptionController;
use App\Http\Controllers\Api\ExternalController;
use App\Http\Controllers\Api\LocationController;
use App\Http\Controllers\Api\ShipmentController;
use App\Http\Controllers\Api\TrackingController;
use Illuminate\Support\Facades\Route;

// Public Authentication Routes
Route::post('/register', [AuthController::class, 'register']);
Route::post('/login', [AuthController::class, 'login']);

// Protected API Routes (Sanctum)
Route::middleware('auth:sanctum')->group(function () {
    Route::post('/logout', [AuthController::class, 'logout']);
    Route::get('/user', [AuthController::class, 'user']);

    // Dashboard & Notifications
    Route::get('/dashboard/stats', [DashboardController::class, 'stats']);
    Route::get('/notifications', [DashboardController::class, 'notifications']);
    Route::patch('/notifications/{notification}/read', [DashboardController::class, 'markNotificationRead']);

    // Shipments
    Route::get('/shipments', [ShipmentController::class, 'index']);
    Route::get('/shipments/{shipment}', [ShipmentController::class, 'show']);
    Route::get('/shipments/{shipment}/tracking', [TrackingController::class, 'index']);
    Route::get('/shipments/{shipment}/exceptions', [ExceptionController::class, 'index']);

    // Operator & Admin Shipment Management
    Route::middleware('role:admin,operator')->group(function () {
        Route::post('/shipments', [ShipmentController::class, 'store']);
        Route::match(['put', 'patch'], '/shipments/{shipment}', [ShipmentController::class, 'update']);
        Route::post('/shipments/{shipment}/tracking', [TrackingController::class, 'store']);
        Route::post('/shipments/{shipment}/exceptions', [ExceptionController::class, 'store']);
        Route::patch('/exceptions/{exception}', [ExceptionController::class, 'update']);
    });

    // Admin-only Deletion & Master Data Creation
    Route::middleware('role:admin')->group(function () {
        Route::delete('/shipments/{shipment}', [ShipmentController::class, 'destroy']);
        Route::post('/carriers', [CarrierController::class, 'store']);
        Route::post('/locations', [LocationController::class, 'store']);
    });

    // Carriers & Locations Read
    Route::get('/carriers', [CarrierController::class, 'index']);
    Route::get('/locations', [LocationController::class, 'index']);

    // External API Integrations (Geocoding, Weather, Currency & News)
    Route::get('/external/geocode', [ExternalController::class, 'geocode']);
    Route::get('/external/weather', [ExternalController::class, 'weather']);
    Route::get('/external/currency', [ExternalController::class, 'currency']);
    Route::get('/external/news', [ExternalController::class, 'news']);
});
