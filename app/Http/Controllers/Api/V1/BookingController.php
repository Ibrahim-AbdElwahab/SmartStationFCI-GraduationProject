<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\BookingToken;
use App\Models\ChargerPump;
use App\Models\Station;
use App\Services\QueueService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Electronic Queue Token system.
 * A booking is a token in the station's virtual queue — there are no time slots and no
 * reservation of a specific charger/pump.
 */
class BookingController extends Controller
{
    private const ACTIVE_STATUSES = QueueService::ACTIVE_STATUSES;

    public function __construct(private readonly QueueService $queue) {}

    /**
     * Driver: take a queue token at a station.
     * Runs inside a transaction with a row lock on the station so that two drivers
     * cannot take the last place at the same time.
     */
    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'station_id' => ['required', 'uuid', 'exists:stations,station_id'],
            'booking_mode' => ['nullable', 'in:queue_token'],
        ]);

        $userId = $request->user()->user_id;

        return DB::transaction(function () use ($validated, $userId) {
            $station = Station::where('station_id', $validated['station_id'])->lockForUpdate()->first();

            if ($station->verification_status !== 'Verified') {
                return $this->fail('Cannot take a queue token at an unverified station.', 422);
            }

            if (! $station->supports_booking) {
                return $this->fail('This station does not support electronic queue tokens.', 422);
            }

            $units = ChargerPump::where('station_id', $station->station_id);
            if ((clone $units)->exists() && ! (clone $units)->where('availability_status', '!=', 'Unavailable')->exists()) {
                return $this->fail('All units at this station are currently out of service.', 422);
            }

            $alreadyQueued = BookingToken::where('user_id', $userId)
                ->where('station_id', $station->station_id)
                ->whereIn('status', self::ACTIVE_STATUSES)
                ->where('expires_at', '>', now())
                ->exists();

            if ($alreadyQueued) {
                return $this->fail('You already have an active queue token for this station.', 409);
            }

            if ($station->queue_capacity > 0) {
                $activeTokens = BookingToken::where('station_id', $station->station_id)
                    ->whereIn('status', self::ACTIVE_STATUSES)
                    ->where('expires_at', '>', now())
                    ->count();

                if ($activeTokens >= $station->queue_capacity) {
                    return $this->fail('The station queue is full. Please try again later.', 409);
                }
            }

            $booking = BookingToken::create([
                'user_id' => $userId,
                'station_id' => $station->station_id,
                'booking_mode' => 'queue_token',
                'token_code' => $this->generateTokenCode(),
                'issued_at' => now(),
                'expires_at' => now()->addMinutes((int) config('smartstation.queue_token_ttl_minutes')),
                'status' => 'Confirmed',
            ]);

            $this->queue->refresh((string) $station->station_id);

            return response()->json([
                'success' => true,
                'message' => 'Queue token issued successfully.',
                'data' => $booking->load('station:station_id,name,address'),
            ], 201);
        });
    }

    /**
     * Driver: List own tokens
     */
    public function myBookings(Request $request): JsonResponse
    {
        $query = BookingToken::where('user_id', $request->user()->user_id)
            ->with('station:station_id,name,station_type,address')
            ->latest();

        return $this->listResponse($request, $query, 'Driver bookings retrieved.');
    }

    /**
     * Driver: Cancel an active token
     */
    public function cancel(Request $request, string $bookingId): JsonResponse
    {
        $owned = BookingToken::where('booking_id', $bookingId)
            ->where('user_id', $request->user()->user_id)
            ->exists();

        if (! $owned) {
            return $this->fail('Booking not found.', 404);
        }

        return $this->finish($bookingId, 'Cancelled', 'Booking cancelled successfully.');
    }

    /**
     * Operator / Admin: List tokens for a specific station
     */
    public function stationBookings(Request $request, string $stationId): JsonResponse
    {
        $station = Station::where('station_id', $stationId)->first();
        if (! $station) {
            return $this->fail('Station not found.', 404);
        }

        $user = $request->user();
        if ($user->role !== 'System_Admin' && $station->operator_id !== $user->user_id) {
            return $this->fail('Forbidden: Not your station.', 403);
        }

        $query = BookingToken::where('station_id', $stationId)
            ->with('user:user_id,full_name,phone')
            ->latest();

        return $this->listResponse($request, $query, 'Station bookings retrieved.');
    }

    /**
     * Operator / Admin: check-in a driver or close a token.
     * Only active tokens (Pending / Confirmed) can move to a final status.
     */
    public function updateStatus(Request $request, string $bookingId): JsonResponse
    {
        $booking = BookingToken::with('station')->where('booking_id', $bookingId)->first();
        if (! $booking) {
            return $this->fail('Booking not found.', 404);
        }

        $user = $request->user();
        if ($user->role !== 'System_Admin' && $booking->station->operator_id !== $user->user_id) {
            return $this->fail('Forbidden: Not your station booking.', 403);
        }

        $validated = $request->validate([
            'status' => ['required', 'in:Checked_In,No_Show,Expired,Cancelled'],
        ]);

        return $this->finish($bookingId, $validated['status'], "Booking status updated to {$validated['status']}.");
    }

    /**
     * Admin: List all tokens across all stations
     */
    public function adminIndex(Request $request): JsonResponse
    {
        $query = BookingToken::with(['user:user_id,full_name,phone', 'station:station_id,name,station_type'])
            ->latest();

        return $this->listResponse($request, $query, 'All bookings retrieved.');
    }

    /**
     * Move an active token to a final status and release its place in the queue.
     * The row is locked and re-read so that two concurrent requests (e.g. cancel + check-in)
     * cannot both succeed.
     */
    private function finish(string $bookingId, string $status, string $message): JsonResponse
    {
        return DB::transaction(function () use ($bookingId, $status, $message) {
            $booking = BookingToken::where('booking_id', $bookingId)->lockForUpdate()->first();

            if (! $booking) {
                return $this->fail('Booking not found.', 404);
            }

            if (! in_array($booking->status, self::ACTIVE_STATUSES, true)) {
                return $this->fail("Booking is already '{$booking->status}' and can no longer change.", 422);
            }

            $booking->update(['status' => $status]);
            $this->queue->refresh((string) $booking->station_id);

            return response()->json(['success' => true, 'message' => $message, 'data' => $booking]);
        });
    }

    private function generateTokenCode(): string
    {
        do {
            $code = 'SS-'.strtoupper(Str::random(6));
        } while (BookingToken::where('token_code', $code)->exists());

        return $code;
    }

    private function fail(string $message, int $status): JsonResponse
    {
        return response()->json(['success' => false, 'message' => $message], $status);
    }
}
