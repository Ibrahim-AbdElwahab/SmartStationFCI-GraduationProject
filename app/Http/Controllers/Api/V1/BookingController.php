<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\BookingToken;
use App\Models\ChargerPump;
use App\Models\Station;
use App\Services\QueueService;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class BookingController extends Controller
{
    private const ACTIVE_STATUSES = ['Pending', 'Confirmed'];

    public function __construct(private readonly QueueService $queue)
    {
    }

    /**
     * Driver: Create a booking / queue token.
     * Runs inside a transaction with a row lock on the station so that two drivers
     * cannot take the last place at the same time.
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

        $userId = $request->user()->user_id;

        return DB::transaction(function () use ($validated, $userId) {
            $station = Station::where('station_id', $validated['station_id'])->lockForUpdate()->first();

            if ($station->verification_status !== 'Verified') {
                return $this->fail('Cannot book at an unverified station.', 422);
            }

            if (!$station->supports_booking) {
                return $this->fail('This station does not support advance booking or queue tokens.', 422);
            }

            if (!empty($validated['unit_id'])) {
                $unit = ChargerPump::where('unit_id', $validated['unit_id'])
                    ->where('station_id', $station->station_id)
                    ->first();

                if (!$unit) {
                    return $this->fail('Selected unit does not belong to this station.', 422);
                }

                if ($unit->availability_status === 'Unavailable') {
                    return $this->fail('Selected charger/pump unit is currently out of service.', 422);
                }
            }

            // One active booking per driver per station
            $existingActive = BookingToken::where('user_id', $userId)
                ->where('station_id', $station->station_id)
                ->whereIn('status', self::ACTIVE_STATUSES)
                ->where('expires_at', '>', now())
                ->exists();

            if ($existingActive) {
                return $this->fail('You already have an active booking token for this station.', 409);
            }

            $isScheduled = $validated['booking_mode'] === 'scheduled_slot';
            $slotStart = $isScheduled ? Carbon::parse($validated['slot_start_at']) : null;
            $slotEnd = $isScheduled ? Carbon::parse($validated['slot_end_at']) : null;

            if ($isScheduled) {
                $conflict = $this->slotConflict($station, $validated['unit_id'] ?? null, $slotStart, $slotEnd);
                if ($conflict) {
                    return $this->fail($conflict, 409);
                }
            } elseif ($station->queue_capacity > 0) {
                $activeTokens = BookingToken::where('station_id', $station->station_id)
                    ->where('booking_mode', 'queue_token')
                    ->whereIn('status', self::ACTIVE_STATUSES)
                    ->where('expires_at', '>', now())
                    ->count();

                if ($activeTokens >= $station->queue_capacity) {
                    return $this->fail('The station queue is full. Please try again later.', 409);
                }
            }

            $expiresAt = $isScheduled
                ? $slotEnd->copy()->addMinutes(config('smartstation.slot_grace_minutes'))
                : now()->addMinutes(config('smartstation.queue_token_ttl_minutes'));

            $booking = BookingToken::create([
                'user_id'       => $userId,
                'station_id'    => $station->station_id,
                'unit_id'       => $validated['unit_id'] ?? null,
                'booking_mode'  => $validated['booking_mode'],
                'token_code'    => $this->generateTokenCode(),
                'slot_start_at' => $slotStart,
                'slot_end_at'   => $slotEnd,
                'issued_at'     => now(),
                'expires_at'    => $expiresAt,
                'status'        => 'Confirmed',
            ]);

            $this->queue->adjust((string) $station->station_id, config('smartstation.minutes_per_booking'));

            return response()->json([
                'success' => true,
                'message' => 'Booking token issued successfully.',
                'data'    => $booking->load(['station:station_id,name,address', 'unit']),
            ], 201);
        });
    }

    /**
     * Driver: List own bookings
     */
    public function myBookings(Request $request): JsonResponse
    {
        $query = BookingToken::where('user_id', $request->user()->user_id)
            ->with(['station:station_id,name,station_type,address', 'unit'])
            ->latest();

        return $this->listResponse($request, $query, 'Driver bookings retrieved.');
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
            return $this->fail('Booking not found.', 404);
        }

        if (!in_array($booking->status, self::ACTIVE_STATUSES, true)) {
            return $this->fail("Cannot cancel a booking with status '{$booking->status}'.", 422);
        }

        DB::transaction(function () use ($booking) {
            $booking->update(['status' => 'Cancelled']);
            $this->queue->adjust((string) $booking->station_id, -config('smartstation.minutes_per_booking'));
        });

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
            return $this->fail('Station not found.', 404);
        }

        $user = $request->user();
        if ($user->role !== 'System_Admin' && $station->operator_id !== $user->user_id) {
            return $this->fail('Forbidden: Not your station.', 403);
        }

        $query = BookingToken::where('station_id', $stationId)
            ->with(['user:user_id,full_name,phone', 'unit'])
            ->latest();

        return $this->listResponse($request, $query, 'Station bookings retrieved.');
    }

    /**
     * Operator / Admin: Check-in driver or update booking status.
     * Only active bookings (Pending / Confirmed) can be moved to a final status.
     */
    public function updateStatus(Request $request, string $bookingId): JsonResponse
    {
        $booking = BookingToken::with('station')->where('booking_id', $bookingId)->first();
        if (!$booking) {
            return $this->fail('Booking not found.', 404);
        }

        $user = $request->user();
        if ($user->role !== 'System_Admin' && $booking->station->operator_id !== $user->user_id) {
            return $this->fail('Forbidden: Not your station booking.', 403);
        }

        $validated = $request->validate([
            'status' => ['required', 'in:Checked_In,No_Show,Expired,Cancelled'],
        ]);

        if (!in_array($booking->status, self::ACTIVE_STATUSES, true)) {
            return $this->fail("Booking is already '{$booking->status}' and can no longer change.", 422);
        }

        DB::transaction(function () use ($booking, $validated) {
            $booking->update(['status' => $validated['status']]);
            $this->queue->adjust((string) $booking->station_id, -config('smartstation.minutes_per_booking'));
        });

        return response()->json([
            'success' => true,
            'message' => "Booking status updated to {$validated['status']}.",
            'data'    => $booking,
        ]);
    }

    /**
     * Admin: List all bookings across all stations
     */
    public function adminIndex(Request $request): JsonResponse
    {
        $query = BookingToken::with(['user:user_id,full_name,phone', 'station:station_id,name,station_type', 'unit'])
            ->latest();

        return $this->listResponse($request, $query, 'All bookings retrieved.');
    }

    /**
     * Returns an error message when the requested slot cannot be served, otherwise null.
     */
    private function slotConflict(Station $station, ?string $unitId, Carbon $start, Carbon $end): ?string
    {
        $overlapping = BookingToken::where('station_id', $station->station_id)
            ->where('booking_mode', 'scheduled_slot')
            ->whereIn('status', self::ACTIVE_STATUSES)
            ->where('slot_start_at', '<', $end)
            ->where('slot_end_at', '>', $start);

        if ($unitId) {
            return (clone $overlapping)->where('unit_id', $unitId)->exists()
                ? 'This unit is already booked for the selected time slot.'
                : null;
        }

        $units = ChargerPump::where('station_id', $station->station_id)
            ->where('availability_status', '!=', 'Unavailable')
            ->count();

        if ($units > 0 && $overlapping->count() >= $units) {
            return 'All units at this station are booked for the selected time slot.';
        }

        return null;
    }

    private function generateTokenCode(): string
    {
        do {
            $code = 'SS-' . strtoupper(Str::random(6));
        } while (BookingToken::where('token_code', $code)->exists());

        return $code;
    }

    private function fail(string $message, int $status): JsonResponse
    {
        return response()->json(['success' => false, 'message' => $message], $status);
    }
}
