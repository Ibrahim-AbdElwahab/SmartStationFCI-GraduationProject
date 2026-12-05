<?php

use App\Http\Controllers\Api\V1\AuthController;
use App\Http\Controllers\Api\V1\BookingController;
use App\Http\Controllers\Api\V1\FeedbackController;
use App\Http\Controllers\Api\V1\GisSiteController;
use App\Http\Controllers\Api\V1\StationController;
use App\Http\Controllers\Api\V1\StationOperationController;
use App\Models\GisCandidateSite;
use App\Models\Station;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

Route::prefix('v1')->group(function () {
    Route::get('/ping', fn() => response()->json(['success' => true, 'message' => 'Smart Station API v1 is running']));

    // 1. Authentication
    Route::prefix('auth')->group(function () {
        Route::post('/register', [AuthController::class, 'register']);
        Route::post('/login', [AuthController::class, 'login']);

        Route::middleware('auth:sanctum')->group(function () {
            Route::get('/me', [AuthController::class, 'me']);
            Route::post('/logout', [AuthController::class, 'logout']);
        });
    });

    // 2. Public Discovery (Stations, Reviews & Investor GIS Preview)
    Route::get('/stations', [StationController::class, 'index']);
    Route::get('/stations/{station}', [StationController::class, 'show']);
    Route::get('/stations/{station}/feedbacks', [FeedbackController::class, 'stationFeedbacks']);

    Route::get('/investor/candidate-sites', function (Request $request) {
        $query = GisCandidateSite::orderBy('coverage_gap_rank');

        if ($request->filled('type') && strtoupper((string) $request->input('type')) !== 'ALL') {
            $query->where('station_type', strtoupper((string) $request->input('type')));
        }

        $sites = $query->get();
        $operatingStations = Station::where('verification_status', 'Verified')->get();

        $haversine = function ($lat1, $lon1, $lat2, $lon2) {
            $r = 6371;
            $dLat = deg2rad($lat2 - $lat1);
            $dLon = deg2rad($lon2 - $lon1);
            $a = sin($dLat / 2) ** 2 + cos(deg2rad($lat1)) * cos(deg2rad($lat2)) * sin($dLon / 2) ** 2;
            return round($r * 2 * atan2(sqrt($a), sqrt(1 - $a)), 2);
        };

        return response()->json([
            'type' => 'FeatureCollection',
            'study_area' => 'Zagazig, Sharqia, Egypt',
            'count' => $sites->count(),
            'features' => $sites->map(function (GisCandidateSite $site) use ($operatingStations, $haversine) {
                $nearest = null;
                $minDist = null;

                foreach ($operatingStations as $st) {
                    if ($st->latitude && $st->longitude) {
                        $d = $haversine($site->latitude, $site->longitude, $st->latitude, $st->longitude);
                        if ($minDist === null || $d < $minDist) {
                            $minDist = $d;
                            $nearest = $st;
                        }
                    }
                }

                return [
                    'type' => 'Feature',
                    'geometry' => [
                        'type' => 'Point',
                        'coordinates' => [(float) $site->longitude, (float) $site->latitude],
                    ],
                    'properties' => [
                        'site_id'                     => $site->site_id,
                        'source_fid'                  => $site->source_fid,
                        'site_name'                   => $site->site_name,
                        'station_type'                => $site->station_type,
                        'corridor'                    => $site->corridor,
                        'ahp_suitability_score'       => $site->ahp_suitability_score,
                        'solar_score'                 => $site->solar_irradiance,
                        'land_score'                  => $site->land_score,
                        'coverage_gap_rank'           => $site->coverage_gap_rank,
                        'analysis_date'               => optional($site->analysis_date)->format('Y-m-d'),
                        'nearest_station_name'        => $nearest->name ?? 'لا توجد محطة قريبة مسجلة',
                        'nearest_station_type'        => $nearest->station_type ?? null,
                        'nearest_station_distance_km' => $minDist,
                        'nearest_station_coords'      => $nearest ? [(float) $nearest->longitude, (float) $nearest->latitude] : null,
                    ],
                ];
            }),
        ]);
    });

    // 3. Protected Routes
    Route::middleware('auth:sanctum')->group(function () {

        // Driver: Bookings & Feedbacks
        Route::middleware('role:Driver,System_Admin')->group(function () {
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
