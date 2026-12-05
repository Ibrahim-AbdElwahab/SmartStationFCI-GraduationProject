<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\BookingToken;
use App\Models\ChargerPump;
use App\Models\Station;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

class BookingController extends Controller
{
    /**
     * Driver: Create a booking / queue token
     */
    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'station_id'    => ['required', 'uuid', 'exists:stations,station_id'],
            'unit_id'       => ['nullable', 'uuid', 'exists:charger_pumps,unit_id'],
            'booking_mode'  => ['required', 'in:scheduled_slot,queue_token'],
            'slot_start_at' => ['required_if:booking_mode,scheduled_slot', 'nullable', 'date', 'after:now'],
            'slot_end_at'   => ['required_if:booking_mode,scheduled_slot', 'nullable', 'date', 'after:slot_start_at'],
        ]);

        $station = Station::where('station_id', $validated['station_id'])->first();

        if ($station->verification_status !== 'Verified') {
            return response()->json([
                'success' => false,
                'message' => 'Cannot book at an unverified station.',
            ], 422);
        }

        if (!$station->supports_booking) {
            return response()->json([
                'success' => false,
                'message' => 'This station does not support advance booking or queue tokens.',
            ], 422);
        }

        if (!empty($validated['unit_id'])) {
            $unit = ChargerPump::where('unit_id', $validated['unit_id'])
                ->where('station_id', $station->station_id)
                ->first();

            if (!$unit) {
                return response()->json([
                    'success' => false,
                    'message' => 'Selected unit does not belong to this station.',
                ], 422);
            }

            if ($unit->availability_status === 'Unavailable') {
                return response()->json([
                    'success' => false,
                    'message' => 'Selected charger/pump unit is currently out of service.',
                ], 422);
            }
        }

        // Prevent duplicate active bookings for the same driver at the same station
        $existingActive = BookingToken::where('user_id', $request->user()->user_id)
            ->where('station_id', $station->station_id)
            ->whereIn('status', ['Pending', 'Confirmed'])
            ->where('expires_at', '>', now())
            ->exists();

        if ($existingActive) {
            return response()->json([
                'success' => false,
                'message' => 'You already have an active booking token for this station.',
            ], 409);
        }

        $isScheduled = $validated['booking_mode'] === 'scheduled_slot';
        $slotStart = $isScheduled ? Carbon::parse($validated['slot_start_at']) : null;
        $slotEnd = $isScheduled ? Carbon::parse($validated['slot_end_at']) : null;
        $expiresAt = $isScheduled ? $slotEnd->copy()->addMinutes(15) : now()->addMinutes(45);

        $tokenCode = 'SS-' . strtoupper(Str::random(6));

        $booking = BookingToken::create([
            'user_id'       => $request->user()->user_id,
            'station_id'    => $station->station_id,
            'unit_id'       => $validated['unit_id'] ?? null,
            'booking_mode'  => $validated['booking_mode'],
            'token_code'    => $tokenCode,
            'slot_start_at' => $slotStart,
            'slot_end_at'   => $slotEnd,
            'issued_at'     => now(),
            'expires_at'    => $expiresAt,
            'status'        => 'Confirmed',
        ]);

        // زيادة وقت الانتظار المتوقع في الطابور تلقائياً عند إصدار حجز جديد
        $this->adjustStationQueue((string) $station->station_id, 4);

        return response()->json([
            'success' => true,
            'message' => 'Booking token issued successfully.',
            'data'    => $booking->load(['station:station_id,name,address', 'unit']),
        ], 201);
    }

    /**
     * Driver: List own bookings
     */
    public function myBookings(Request $request): JsonResponse
    {
        $bookings = BookingToken::where('user_id', $request->user()->user_id)
            ->with(['station:station_id,name,station_type,address', 'unit'])
            ->latest()
            ->get();

        return response()->json([
            'success' => true,
            'message' => 'Driver bookings retrieved.',
            'data'    => $bookings,
        ]);
    }

    /**
     * Driver: Cancel an active booking
     */
    public function cancel(Request $request, string $bookingId): JsonResponse
    {
        $booking = BookingToken::where('booking_id', $bookingId)
            ->where('user_id', $request->user()->user_id)
            ->first();

        if (!$booking) {
            return response()->json(['success' => false, 'message' => 'Booking not found.'], 404);
        }

        if (!in_array($booking->status, ['Pending', 'Confirmed'], true)) {
            return response()->json([
                'success' => false,
                'message' => "Cannot cancel a booking with status '{$booking->status}'.",
            ], 422);
        }

        $booking->update(['status' => 'Cancelled']);

        // تقليل وقت الانتظار تلقائياً عند إلغاء السائق للحجز
        $this->adjustStationQueue((string) $booking->station_id, -4);

        return response()->json([
            'success' => true,
            'message' => 'Booking cancelled successfully.',
            'data'    => $booking,
        ]);
    }

    /**
     * Operator / Admin: List bookings for a specific station
     */
    public function stationBookings(Request $request, string $stationId): JsonResponse
    {
        $station = Station::where('station_id', $stationId)->first();
        if (!$station) {
            return response()->json(['success' => false, 'message' => 'Station not found.'], 404);
        }

        $user = $request->user();
        if ($user->role !== 'System_Admin' && $station->operator_id !== $user->user_id) {
            return response()->json(['success' => false, 'message' => 'Forbidden: Not your station.'], 403);
        }

        $bookings = BookingToken::where('station_id', $stationId)
            ->with(['user:user_id,full_name,phone', 'unit'])
            ->latest()
            ->get();

        return response()->json([
            'success' => true,
            'message' => 'Station bookings retrieved.',
            'data'    => $bookings,
        ]);
    }

    /**
     * Operator / Admin: Check-in driver or update booking status
     */
    public function updateStatus(Request $request, string $bookingId): JsonResponse
    {
        $booking = BookingToken::with('station')->where('booking_id', $bookingId)->first();
        if (!$booking) {
            return response()->json(['success' => false, 'message' => 'Booking not found.'], 404);
        }

        $user = $request->user();
        if ($user->role !== 'System_Admin' && $booking->station->operator_id !== $user->user_id) {
            return response()->json(['success' => false, 'message' => 'Forbidden: Not your station booking.'], 403);
        }

        $validated = $request->validate([
            'status' => ['required', 'in:Checked_In,No_Show,Expired,Cancelled'],
        ]);

        $wasActive = in_array($booking->status, ['Pending', 'Confirmed'], true);
        $booking->update(['status' => $validated['status']]);

        // تقليل وقت الانتظار تلقائياً عند دخول السيارة أو انتهاء/إلغاء الحجز
        if ($wasActive) {
            $this->adjustStationQueue((string) $booking->station_id, -4);
        }

        return response()->json([
            'success' => true,
            'message' => "Booking status updated to {$validated['status']}.",
            'data'    => $booking,
        ]);
    }

    /**
     * Admin: List all bookings across all stations
     */
    public function adminIndex(): JsonResponse
    {
        $bookings = BookingToken::with(['user:user_id,full_name,phone', 'station:station_id,name,station_type', 'unit'])
            ->latest()
            ->get();

        return response()->json([
            'success' => true,
            'message' => 'All bookings retrieved.',
            'data'    => $bookings,
        ]);
    }

    /**
     * تحديث حالة الطابور ووقت الانتظار المتوقع للمحطة في PostgreSQL
     */
    private function adjustStationQueue(string $stationId, int $deltaMins): void
    {
        $columns = Schema::getColumns('queue_statuses');
        $columnNames = array_column($columns, 'name');
        $orderCol = in_array('created_at', $columnNames, true)
            ? 'created_at'
            : (in_array('recorded_at', $columnNames, true) ? 'recorded_at' : $columnNames[0]);

        $latest = DB::table('queue_statuses')
            ->where('station_id', $stationId)
            ->orderByDesc($orderCol)
            ->first();

        $currentWait = $latest ? (int) $latest->estimated_wait_mins : 0;
        $newWait = max(0, $currentWait + $deltaMins);
        $category = $newWait <= 7 ? 'Low' : ($newWait <= 15 ? 'Medium' : 'Crowded');

        $row = [
            'station_id'          => $stationId,
            'queue_category'      => $category,
            'estimated_wait_mins' => $newWait,
        ];

        // تعبئة المفتاح الأساسي UUID تلقائياً إذا كان الجدول يستخدم UUID بدون Default
        foreach ($columns as $col) {
            if ($col['type_name'] === 'uuid' && $col['name'] !== 'station_id' && !$col['nullable'] && empty($col['default'])) {
                $row[$col['name']] = (string) Str::uuid();
            }
        }

        if (in_array('vehicles_count', $columnNames, true)) {
            $row['vehicles_count'] = max(0, (int) round($newWait / 3));
        }
        if (in_array('recorded_at', $columnNames, true)) {
            $row['recorded_at'] = now();
        }
        if (in_array('created_at', $columnNames, true)) {
            $row['created_at'] = now();
        }
        if (in_array('updated_at', $columnNames, true)) {
            $row['updated_at'] = now();
        }

        DB::table('queue_statuses')->insert($row);
    }
}
