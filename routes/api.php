<?php

use App\Http\Controllers\Api\V1\AuthController;
use App\Http\Controllers\Api\V1\BookingController;
use App\Http\Controllers\Api\V1\FeedbackController;
use App\Http\Controllers\Api\V1\GisSiteController;
use App\Http\Controllers\Api\V1\InvestorController;
use App\Http\Controllers\Api\V1\StationController;
use App\Http\Controllers\Api\V1\StationOperationController;
use Illuminate\Support\Facades\Route;

Route::prefix('v1')->group(function () {
    Route::get('/ping', fn () => response()->json(['success' => true, 'message' => 'Smart Station API v1 is running']));

    // 1. Authentication
    Route::prefix('auth')->group(function () {
        Route::post('/register', [AuthController::class, 'register'])->middleware('throttle:5,1');
        Route::post('/login', [AuthController::class, 'login'])->middleware('throttle:10,1');
        Route::post('/demo-login', [AuthController::class, 'demoLogin'])->middleware('throttle:30,1');

        Route::middleware('auth:sanctum')->group(function () {
            Route::get('/me', [AuthController::class, 'me']);
            Route::post('/logout', [AuthController::class, 'logout']);
        });
    });

    // 2. Public Discovery (Stations, Reviews & Investor GIS Preview)
    Route::get('/stations', [StationController::class, 'index']);
    Route::get('/stations/{station}', [StationController::class, 'show']);
    Route::get('/stations/{station}/feedbacks', [FeedbackController::class, 'stationFeedbacks']);

    Route::get('/investor/candidate-sites', [InvestorController::class, 'candidateSites']);

    // 3. Protected Routes
    Route::middleware('auth:sanctum')->group(function () {

        // Driver: Bookings & Feedbacks (drivers only; admins use /admin/bookings)
        Route::middleware('role:Driver')->group(function () {
            Route::post('/bookings', [BookingController::class, 'store']);
            Route::get('/bookings/my', [BookingController::class, 'myBookings']);
            Route::patch('/bookings/{booking}/cancel', [BookingController::class, 'cancel']);

            Route::post('/feedbacks', [FeedbackController::class, 'store']);
            Route::get('/feedbacks/my', [FeedbackController::class, 'myFeedbacks']);
        });

        // Station Operator & Admin: Stations, Units, Services, Live Queue, Bookings & Tickets
        Route::middleware('role:Station_Operator,System_Admin')->group(function () {
            Route::get('/operator/stations', [StationController::class, 'myStations']);
            Route::post('/stations', [StationController::class, 'store']);
            Route::put('/stations/{station}', [StationController::class, 'update']);

            Route::post('/stations/{station}/units', [StationOperationController::class, 'addUnit']);
            Route::patch('/units/{unit}/status', [StationOperationController::class, 'updateUnitStatus']);
            Route::post('/stations/{station}/services', [StationOperationController::class, 'addService']);
            Route::patch('/services/{service}', [StationOperationController::class, 'updateService']);
            Route::post('/stations/{station}/queue-status', [StationOperationController::class, 'reportQueueStatus']);

            Route::get('/operator/stations/{station}/bookings', [BookingController::class, 'stationBookings']);
            Route::patch('/bookings/{booking}/status', [BookingController::class, 'updateStatus']);

            Route::get('/operator/feedbacks', [FeedbackController::class, 'operatorFeedbacks']);
            Route::post('/feedbacks/{feedback}/respond', [FeedbackController::class, 'respond']);
        });

        // Investor, Operator & Admin: GIS Candidate Sites & Market Analytics
        Route::middleware('role:Investor,Station_Operator,System_Admin')->group(function () {
            Route::get('/gis-sites', [GisSiteController::class, 'index']);
            Route::get('/analytics/summary', [GisSiteController::class, 'analyticsSummary']);
        });

        // System Admin: Station Verification & GIS Data Ingestion
        Route::middleware('role:System_Admin')->group(function () {
            Route::get('/admin/stations/pending', [StationController::class, 'pendingStations']);
            Route::patch('/admin/stations/{station}/verify', [StationController::class, 'verify']);
            Route::post('/admin/gis-sites', [GisSiteController::class, 'store']);
            Route::get('/admin/stations', [StationController::class, 'adminIndex']);
            Route::get('/admin/bookings', [BookingController::class, 'adminIndex']);
            Route::get('/admin/users', [AuthController::class, 'adminUsers']);
            Route::patch('/admin/users/{user}/status', [AuthController::class, 'updateUserStatus']);
        });
    });
});
