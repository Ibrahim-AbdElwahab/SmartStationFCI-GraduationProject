<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\ChargerPump;
use App\Models\QueueStatus;
use App\Models\Station;
use App\Models\StationService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class StationOperationController extends Controller
{
    private function authorizeStationOwner(Request $request, string $stationId): ?Station
    {
        $station = Station::where('station_id', $stationId)->first();
        if (!$station) {
            return null;
        }

        $user = $request->user();
        if ($user->role !== 'System_Admin' && $station->operator_id !== $user->user_id) {
            abort(403, 'Forbidden: You do not own this station.');
        }

        return $station;
    }

    /**
     * Operator / Admin: Add a charger or CNG pump unit to a station
     */
    public function addUnit(Request $request, string $stationId): JsonResponse
    {
        $station = $this->authorizeStationOwner($request, $stationId);
        if (!$station) {
            return response()->json(['success' => false, 'message' => 'Station not found.'], 404);
        }

        $validated = $request->validate([
            'unit_category'            => ['required', 'in:EV_Charger,CNG_Pump'],
            'connector_or_nozzle_type' => ['required', 'string', 'max:50'],
            'power_kw_or_pressure_bar' => ['nullable', 'numeric', 'min:0'],
            'availability_status'      => ['sometimes', 'in:Available,Occupied,Unavailable,Unknown'],
        ]);

        $unit = ChargerPump::create([
            'station_id'               => $station->station_id,
            'unit_category'            => $validated['unit_category'],
            'connector_or_nozzle_type' => $validated['connector_or_nozzle_type'],
            'power_kw_or_pressure_bar' => $validated['power_kw_or_pressure_bar'] ?? null,
            'availability_status'      => $validated['availability_status'] ?? 'Available',
        ]);

        return response()->json([
            'success' => true,
            'message' => 'Charging/pump unit added successfully.',
            'data'    => $unit,
        ], 201);
    }

    /**
     * Operator / Admin: Update live availability of a charger/pump unit
     */
    public function updateUnitStatus(Request $request, string $unitId): JsonResponse
    {
        $unit = ChargerPump::with('station')->where('unit_id', $unitId)->first();
        if (!$unit) {
            return response()->json(['success' => false, 'message' => 'Unit not found.'], 404);
        }

        $user = $request->user();
        if ($user->role !== 'System_Admin' && $unit->station->operator_id !== $user->user_id) {
            return response()->json(['success' => false, 'message' => 'Forbidden: Not your station unit.'], 403);
        }

        $validated = $request->validate([
            'availability_status' => ['required', 'in:Available,Occupied,Unavailable,Unknown'],
        ]);

        $unit->update(['availability_status' => $validated['availability_status']]);

        return response()->json([
            'success' => true,
            'message' => 'Unit status updated.',
            'data'    => $unit,
        ]);
    }

    /**
     * Operator / Admin: Add an amenity/service to a station
     */
    public function addService(Request $request, string $stationId): JsonResponse
    {
        $station = $this->authorizeStationOwner($request, $stationId);
        if (!$station) {
            return response()->json(['success' => false, 'message' => 'Station not found.'], 404);
        }

        $validated = $request->validate([
            'service_type' => ['required', 'string', 'max:50'],
            'details'      => ['nullable', 'string'],
            'is_available' => ['sometimes', 'boolean'],
        ]);

        $service = StationService::create([
            'station_id'   => $station->station_id,
            'service_type' => $validated['service_type'],
            'details'      => $validated['details'] ?? null,
            'is_available' => $validated['is_available'] ?? true,
        ]);

        return response()->json([
            'success' => true,
            'message' => 'Station service added.',
            'data'    => $service,
        ], 201);
    }

    /**
     * Operator / Admin: Toggle availability of a station service
     */
    public function updateService(Request $request, string $serviceId): JsonResponse
    {
        $service = StationService::with('station')->where('service_id', $serviceId)->first();
        if (!$service) {
            return response()->json(['success' => false, 'message' => 'Service not found.'], 404);
        }

        $user = $request->user();
        if ($user->role !== 'System_Admin' && $service->station->operator_id !== $user->user_id) {
            return response()->json(['success' => false, 'message' => 'Forbidden: Not your station service.'], 403);
        }

        $validated = $request->validate([
            'details'      => ['sometimes', 'nullable', 'string'],
            'is_available' => ['sometimes', 'boolean'],
        ]);

        $service->update($validated);

        return response()->json([
            'success' => true,
            'message' => 'Service updated.',
            'data'    => $service,
        ]);
    }

    /**
     * Operator / Admin: Publish a new live queue status report
     */
    public function reportQueueStatus(Request $request, string $stationId): JsonResponse
    {
        $station = $this->authorizeStationOwner($request, $stationId);
        if (!$station) {
            return response()->json(['success' => false, 'message' => 'Station not found.'], 404);
        }

        $validated = $request->validate([
            'queue_category'      => ['required', 'in:Empty,Low,Medium,Crowded,Unknown'],
            'estimated_wait_mins' => ['nullable', 'integer', 'min:0', 'max:300'],
            'source_type'         => ['sometimes', 'in:operator_manual,telemetry,test_import'],
        ]);

        $queue = QueueStatus::create([
            'station_id'          => $station->station_id,
            'reported_by_user_id' => $request->user()->user_id,
            'queue_category'      => $validated['queue_category'],
            'estimated_wait_mins' => $validated['estimated_wait_mins'] ?? null,
            'source_type'         => $validated['source_type'] ?? 'operator_manual',
            'observed_at'         => now(),
        ]);

        return response()->json([
            'success' => true,
            'message' => 'Live queue status updated.',
            'data'    => $queue,
        ], 201);
    }
}
