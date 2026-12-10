<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\BookingToken;
use App\Models\GisCandidateSite;
use App\Models\Station;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class GisSiteController extends Controller
{
    /**
     * Investor / Operator / Admin: List GIS candidate sites ranked by AHP suitability & coverage gap
     */
    public function index(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'study_area'   => ['nullable', 'string', 'max:150'],
            'station_type' => ['nullable', 'in:EV,CNG,Hybrid'],
            'min_score'    => ['nullable', 'numeric', 'between:0,5'],
            'per_page'     => ['nullable', 'integer', 'min:1', 'max:100'],
        ]);

        $query = GisCandidateSite::query()
            ->selectRaw('gis_candidate_sites.*, ST_Y(ST_Centroid(geom::geometry)) AS latitude, ST_X(ST_Centroid(geom::geometry)) AS longitude, ST_AsGeoJSON(geom)::json AS geojson')
            ->withCount('stations')
            ->orderByRaw('coverage_gap_rank ASC NULLS LAST')
            ->orderByDesc('ahp_suitability_score');

        if (!empty($validated['study_area'])) {
            $query->where('study_area', 'ILIKE', "%{$validated['study_area']}%");
        }

        if (!empty($validated['station_type'])) {
            $query->where('recommended_station_type', $validated['station_type']);
        }

        if (isset($validated['min_score'])) {
            $query->where('ahp_suitability_score', '>=', $validated['min_score']);
        }

        return $this->listResponse($request, $query, 'GIS candidate sites retrieved.');
    }

    /**
     * Admin: Import/Create a new GIS candidate site from spatial analysis
     */
    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'site_name'                => ['required', 'string', 'max:150'],
            'study_area'               => ['sometimes', 'string', 'max:150'],
            'recommended_station_type' => ['sometimes', 'in:EV,CNG,Hybrid'],
            'latitude'                 => ['required', 'numeric', 'between:-90,90'],
            'longitude'                => ['required', 'numeric', 'between:-180,180'],
            'ahp_suitability_score'    => ['required', 'numeric', 'between:0,5'],
            'solar_irradiance'         => ['nullable', 'numeric', 'min:0'],
            'coverage_gap_rank'        => ['nullable', 'integer', 'min:1'],
            'analysis_date'            => ['required', 'date'],
            'corridor'                 => ['nullable', 'string', 'max:150'],
            'land_score'               => ['nullable', 'numeric', 'between:0,5'],
        ]);

        $type = $validated['recommended_station_type'] ?? 'EV';

        $site = GisCandidateSite::create([
            'site_name'                => $validated['site_name'],
            'study_area'               => $validated['study_area'] ?? config('smartstation.study_area'),
            'recommended_station_type' => $type,
            'station_type'             => $type,
            'corridor'                 => $validated['corridor'] ?? null,
            'land_score'               => $validated['land_score'] ?? null,
            'latitude'                 => $validated['latitude'],
            'longitude'                => $validated['longitude'],
            'ahp_suitability_score'    => $validated['ahp_suitability_score'],
            'solar_irradiance'         => $validated['solar_irradiance'] ?? null,
            'coverage_gap_rank'        => $validated['coverage_gap_rank'] ?? null,
            'analysis_date'            => $validated['analysis_date'],
        ]);

        DB::statement(
            'UPDATE gis_candidate_sites SET geom = ST_SetSRID(ST_MakePoint(?, ?), 4326)::geography WHERE site_id = ?',
            [(float) $validated['longitude'], (float) $validated['latitude'], $site->site_id]
        );

        $freshSite = GisCandidateSite::selectRaw('gis_candidate_sites.*, ST_Y(ST_Centroid(geom::geometry)) AS latitude, ST_X(ST_Centroid(geom::geometry)) AS longitude')
            ->where('site_id', $site->site_id)
            ->first();

        return response()->json([
            'success' => true,
            'message' => 'GIS candidate site added successfully.',
            'data'    => $freshSite,
        ], 201);
    }

    /**
     * Investor / Admin: High-level market & infrastructure analytics summary
     */
    public function analyticsSummary(): JsonResponse
    {
        $verifiedStations = Station::where('verification_status', 'Verified');

        $summary = [
            'stations' => [
                'total_verified' => (clone $verifiedStations)->count(),
                'ev_only'        => (clone $verifiedStations)->where('station_type', 'EV')->count(),
                'cng_only'       => (clone $verifiedStations)->where('station_type', 'CNG')->count(),
                'hybrid'         => (clone $verifiedStations)->where('station_type', 'Hybrid')->count(),
                'pending_review' => Station::where('verification_status', 'Pending')->count(),
            ],
            'gis_opportunities' => [
                'total_candidate_sites' => GisCandidateSite::count(),
                'ev_recommendations'    => GisCandidateSite::where('recommended_station_type', 'EV')->count(),
                'cng_recommendations'   => GisCandidateSite::where('recommended_station_type', 'CNG')->count(),
                'hybrid_recommendations' => GisCandidateSite::where('recommended_station_type', 'Hybrid')->count(),
                'unoccupied_sites'      => GisCandidateSite::doesntHave('stations')->count(),
                'avg_ahp_score'         => round((float) GisCandidateSite::avg('ahp_suitability_score'), 3),
                'avg_solar_irradiance'  => round((float) GisCandidateSite::avg('solar_irradiance'), 2),
            ],
            'demand_metrics' => [
                'total_bookings'     => BookingToken::count(),
                'confirmed_bookings' => BookingToken::whereIn('status', ['Confirmed', 'Checked_In'])->count(),
            ],
        ];

        return response()->json([
            'success' => true,
            'message' => 'Market & GIS analytics summary retrieved.',
            'data'    => $summary,
        ]);
    }
}
