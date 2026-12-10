<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\ChargerPump;
use App\Models\Station;
use App\Models\StationService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class StationController extends Controller
{
    /**
     * Public: Search & filter verified stations (supports PostGIS spatial radius & distance)
     */
    public function index(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'lat'              => ['nullable', 'numeric', 'between:-90,90', 'required_with:lng'],
            'lng'              => ['nullable', 'numeric', 'between:-180,180', 'required_with:lat'],
            'radius'           => ['nullable', 'numeric', 'min:0.5', 'max:200'], // in km
            'type'             => ['nullable', 'in:EV,CNG,Hybrid'],
            'connector'        => ['nullable', 'string', 'max:50'],
            'supports_booking' => ['nullable', 'boolean'],
            'available_only'   => ['nullable', 'boolean'],
            'search'           => ['nullable', 'string', 'max:100'],
            'per_page'         => ['nullable', 'integer', 'min:1', 'max:100'],
        ]);

        $query = Station::query()
            ->withCoordinates()
            ->where('verification_status', 'Verified')
            ->with([
                'chargerPumps',
                'services' => fn($q) => $q->where('is_available', true),
                'latestQueueStatus',
            ]);

        // Spatial distance & radius filter via PostGIS
        if (isset($validated['lat'], $validated['lng'])) {
            $lat = (float) $validated['lat'];
            $lng = (float) $validated['lng'];
            $radiusMeters = (float) (($validated['radius'] ?? 15) * 1000);

            // All user input is passed as bindings (no string interpolation into SQL)
            $pointSql = 'ST_SetSRID(ST_MakePoint(?, ?), 4326)::geography';

            $query->selectRaw("ROUND((ST_Distance(location, {$pointSql}) / 1000)::numeric, 2) AS distance_km", [$lng, $lat])
                ->whereRaw("ST_DWithin(location, {$pointSql}, ?)", [$lng, $lat, $radiusMeters])
                ->orderByRaw("ST_Distance(location, {$pointSql}) ASC", [$lng, $lat]);
        } else {
            $query->latest();
        }

        if (!empty($validated['type'])) {
            $query->where('station_type', $validated['type']);
        }

        if (isset($validated['supports_booking'])) {
            $query->where('supports_booking', (bool) $validated['supports_booking']);
        }

        if (!empty($validated['search'])) {
            $term = addcslashes($validated['search'], '%_\\');
            $query->where(function ($q) use ($term) {
                $q->where('name', 'ILIKE', "%{$term}%")
                    ->orWhere('address', 'ILIKE', "%{$term}%");
            });
        }

        if (!empty($validated['connector'])) {
            $connector = $validated['connector'];
            $query->whereHas('chargerPumps', fn($q) => $q->where('connector_or_nozzle_type', $connector));
        }

        if (!empty($validated['available_only'])) {
            $query->whereHas('chargerPumps', fn($q) => $q->where('availability_status', 'Available'));
        }

        return $this->listResponse($request, $query, 'Stations retrieved successfully.');
    }

    /**
     * Public: Get full details of a single station
     */
    public function show(string $stationId): JsonResponse
    {
        $station = Station::withCoordinates()
            ->with([
                'operator:user_id,full_name,phone',
                'chargerPumps',
                'services',
                'latestQueueStatus',
                'feedbacks' => fn($q) => $q->with('user:user_id,full_name')->latest()->limit(10),
            ])
            ->where('station_id', $stationId)
            ->first();

        if (!$station) {
            return response()->json([
                'success' => false,
                'message' => 'Station not found.',
            ], 404);
        }

        return response()->json([
            'success' => true,
            'message' => 'Station details retrieved.',
            'data'    => $station,
        ]);
    }

    /**
     * Operator / Admin: List stations owned by the logged-in operator
     */
    public function myStations(Request $request): JsonResponse
    {
        $stations = Station::withCoordinates()
            ->where('operator_id', $request->user()->user_id)
            ->with(['chargerPumps', 'services', 'latestQueueStatus'])
            ->latest()
            ->get();

        return response()->json([
            'success' => true,
            'message' => 'Operator stations retrieved.',
            'data'    => $stations,
        ]);
    }

    /**
     * Operator / Admin: Register a new station with PostGIS coordinates
     */
    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'name'                     => ['required', 'string', 'max:150'],
            'station_type'             => ['required', 'in:EV,CNG,Hybrid'],
            'address'                  => ['required', 'string'],
            'latitude'                 => ['required', 'numeric', 'between:-90,90'],
            'longitude'                => ['required', 'numeric', 'between:-180,180'],
            'opening_hours'            => ['nullable', 'array'],
            'supports_booking'         => ['boolean'],
            'queue_capacity'           => ['integer', 'min:0'],
            'candidate_site_id'        => ['nullable', 'uuid', 'exists:gis_candidate_sites,site_id'],
            'units'                    => ['nullable', 'array'],
            'units.*.unit_category'    => ['required_with:units', 'in:EV_Charger,CNG_Pump'],
            'units.*.connector_or_nozzle_type' => ['required_with:units', 'string', 'max:50'],
            'units.*.power_kw_or_pressure_bar' => ['nullable', 'numeric', 'min:0'],
            'services'                 => ['nullable', 'array'],
            'services.*.service_type'  => ['required_with:services', 'string', 'max:50'],
            'services.*.details'       => ['nullable', 'string'],
        ]);

        $user = $request->user();
        $isAdmin = $user->role === 'System_Admin';

        $station = DB::transaction(function () use ($validated, $user, $isAdmin) {
            $station = Station::create([
                'operator_id'          => $user->user_id,
                'verified_by_admin_id' => $isAdmin ? $user->user_id : null,
                'candidate_site_id'    => $validated['candidate_site_id'] ?? null,
                'name'                 => $validated['name'],
                'station_type'         => $validated['station_type'],
                'address'              => $validated['address'],
                'opening_hours'        => $validated['opening_hours'] ?? ['daily' => '24/7'],
                'supports_booking'     => $validated['supports_booking'] ?? false,
                'queue_capacity'       => $validated['queue_capacity'] ?? 0,
                'verification_status'  => $isAdmin ? 'Verified' : 'Pending',
            ]);

            DB::statement(
                'UPDATE stations SET location = ST_SetSRID(ST_MakePoint(?, ?), 4326)::geography WHERE station_id = ?',
                [(float) $validated['longitude'], (float) $validated['latitude'], $station->station_id]
            );

            if (!empty($validated['units'])) {
                foreach ($validated['units'] as $unit) {
                    ChargerPump::create([
                        'station_id'               => $station->station_id,
                        'unit_category'            => $unit['unit_category'],
                        'connector_or_nozzle_type' => $unit['connector_or_nozzle_type'],
                        'power_kw_or_pressure_bar' => $unit['power_kw_or_pressure_bar'] ?? null,
                        'availability_status'      => 'Available',
                    ]);
                }
            }

            if (!empty($validated['services'])) {
                foreach ($validated['services'] as $service) {
                    StationService::create([
                        'station_id'   => $station->station_id,
                        'service_type' => $service['service_type'],
                        'details'      => $service['details'] ?? null,
                        'is_available' => true,
                    ]);
                }
            }

            return $station;
        });

        $freshStation = Station::withCoordinates()
            ->with(['chargerPumps', 'services'])
            ->where('station_id', $station->station_id)
            ->first();

        return response()->json([
            'success' => true,
            'message' => $isAdmin
                ? 'Station created and verified.'
                : 'Station submitted and awaiting admin verification.',
            'data'    => $freshStation,
        ], 201);
    }

    /**
     * Operator / Admin: Update station details & location
     */
    public function update(Request $request, string $stationId): JsonResponse
    {
        $station = Station::where('station_id', $stationId)->first();

        if (!$station) {
            return response()->json(['success' => false, 'message' => 'Station not found.'], 404);
        }

        $user = $request->user();
        if ($user->role !== 'System_Admin' && $station->operator_id !== $user->user_id) {
            return response()->json(['success' => false, 'message' => 'Forbidden: Not your station.'], 403);
        }

        $validated = $request->validate([
            'name'             => ['sometimes', 'string', 'max:150'],
            'station_type'     => ['sometimes', 'in:EV,CNG,Hybrid'],
            'address'          => ['sometimes', 'string'],
            'latitude'         => ['sometimes', 'numeric', 'between:-90,90', 'required_with:longitude'],
            'longitude'        => ['sometimes', 'numeric', 'between:-180,180', 'required_with:latitude'],
            'opening_hours'    => ['nullable', 'array'],
            'supports_booking' => ['sometimes', 'boolean'],
            'queue_capacity'   => ['sometimes', 'integer', 'min:0'],
        ]);

        $station->update(collect($validated)->except(['latitude', 'longitude'])->all());

        if (isset($validated['latitude'], $validated['longitude'])) {
            DB::statement(
                'UPDATE stations SET location = ST_SetSRID(ST_MakePoint(?, ?), 4326)::geography WHERE station_id = ?',
                [(float) $validated['longitude'], (float) $validated['latitude'], $station->station_id]
            );
        }

        return response()->json([
            'success' => true,
            'message' => 'Station updated successfully.',
            'data'    => Station::withCoordinates()->where('station_id', $station->station_id)->first(),
        ]);
    }

    /**
     * Admin: List all stations awaiting verification
     */
    public function pendingStations(): JsonResponse
    {
        $stations = Station::withCoordinates()
            ->where('verification_status', 'Pending')
            ->with(['operator:user_id,full_name,email,phone', 'chargerPumps', 'services'])
            ->latest()
            ->get();

        return response()->json([
            'success' => true,
            'message' => 'Pending stations retrieved.',
            'count'   => $stations->count(),
            'data'    => $stations,
        ]);
    }

    /**
     * Admin: Approve or reject a station
     */
    public function verify(Request $request, string $stationId): JsonResponse
    {
        $validated = $request->validate([
            'verification_status' => ['required', 'in:Verified,Rejected,Inactive'],
        ]);

        $station = Station::where('station_id', $stationId)->first();

        if (!$station) {
            return response()->json(['success' => false, 'message' => 'Station not found.'], 404);
        }

        $station->update([
            'verification_status'  => $validated['verification_status'],
            'verified_by_admin_id' => $request->user()->user_id,
        ]);

        return response()->json([
            'success' => true,
            'message' => "Station status updated to {$validated['verification_status']}.",
            'data'    => Station::withCoordinates()->where('station_id', $station->station_id)->first(),
        ]);
    }

    /**
     * Admin: List all stations regardless of status
     */
    public function adminIndex(Request $request): JsonResponse
    {
        $query = Station::withCoordinates()
            ->with(['operator:user_id,full_name,email,phone', 'chargerPumps', 'services', 'latestQueueStatus'])
            ->latest();

        return $this->listResponse($request, $query, 'All stations retrieved.');
    }
}
