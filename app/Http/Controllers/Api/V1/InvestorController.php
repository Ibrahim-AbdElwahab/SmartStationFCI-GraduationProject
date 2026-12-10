<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\GisCandidateSite;
use App\Models\Station;
use App\Support\Geo;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class InvestorController extends Controller
{
    /**
     * Public preview of ranked GIS candidate sites (GeoJSON) with the nearest verified station for each.
     */
    public function candidateSites(Request $request): JsonResponse
    {
        $request->validate([
            'type' => ['nullable', 'in:ALL,EV,CNG,HYBRID,Hybrid,all,ev,cng,hybrid'],
        ]);

        $query = GisCandidateSite::query()
            ->whereNotNull('latitude')
            ->whereNotNull('longitude')
            ->orderBy('coverage_gap_rank');

        if ($request->filled('type') && strtoupper((string) $request->input('type')) !== 'ALL') {
            $type = strtoupper((string) $request->input('type'));
            $type = $type === 'HYBRID' ? 'Hybrid' : $type;
            $query->where('station_type', $type);
        }

        $sites = $query->get();

        // withCoordinates() adds latitude/longitude computed from the PostGIS column
        $operatingStations = Station::withCoordinates()
            ->where('verification_status', 'Verified')
            ->get()
            ->filter(fn($st) => $st->latitude !== null && $st->longitude !== null);

        return response()->json([
            'type'       => 'FeatureCollection',
            'study_area' => config('smartstation.study_area'),
            'count'      => $sites->count(),
            'features'   => $sites->map(function (GisCandidateSite $site) use ($operatingStations) {
                $nearest = null;
                $minDist = null;

                foreach ($operatingStations as $st) {
                    $d = Geo::haversineKm(
                        (float) $site->latitude,
                        (float) $site->longitude,
                        (float) $st->latitude,
                        (float) $st->longitude
                    );

                    if ($minDist === null || $d < $minDist) {
                        $minDist = $d;
                        $nearest = $st;
                    }
                }

                return [
                    'type'     => 'Feature',
                    'geometry' => [
                        'type'        => 'Point',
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
            })->values(),
        ]);
    }
}
