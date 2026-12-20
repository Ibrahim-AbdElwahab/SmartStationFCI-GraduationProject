<?php

namespace App\Services;

use App\Models\BookingToken;
use App\Models\ChargerPump;
use App\Models\QueueStatus;

class QueueService
{
    public const SOURCE = 'booking_system';

    public const ACTIVE_STATUSES = ['Pending', 'Confirmed'];

    /**
     * Map an estimated wait (minutes) to a queue category.
     * Categories: Empty, Low, Medium, Crowded (Unknown is only set manually by an operator).
     */
    public static function categoryFor(int $waitMins): string
    {
        return match (true) {
            $waitMins <= 0 => 'Empty',
            $waitMins <= 7 => 'Low',
            $waitMins <= 15 => 'Medium',
            default => 'Crowded',
        };
    }

    /**
     * Estimated wait for a driver arriving now:
     *   ceil(active tickets / usable units) * average service time
     * An operator's recent manual report acts as a lower bound (it captures cars physically waiting
     * that have no electronic ticket).
     */
    public function estimateWaitMins(string $stationId): int
    {
        $units = max(1, ChargerPump::where('station_id', $stationId)
            ->where('availability_status', '!=', 'Unavailable')
            ->count());

        $activeTickets = BookingToken::where('station_id', $stationId)
            ->whereIn('status', self::ACTIVE_STATUSES)
            ->where('expires_at', '>', now())
            ->count();

        $computed = $activeTickets === 0
            ? 0
            : (int) ceil($activeTickets / $units) * (int) config('smartstation.avg_service_minutes');

        $manual = QueueStatus::where('station_id', $stationId)
            ->where('source_type', 'operator_manual')
            ->where('observed_at', '>=', now()->subMinutes((int) config('smartstation.manual_report_ttl_minutes')))
            ->orderByDesc('observed_at')
            ->value('estimated_wait_mins');

        return max($computed, (int) $manual);
    }

    /**
     * Append a fresh queue snapshot computed from the current tickets.
     * Call it inside the same transaction that changed a booking's status.
     */
    public function refresh(string $stationId): QueueStatus
    {
        $wait = $this->estimateWaitMins($stationId);

        return QueueStatus::create([
            'station_id' => $stationId,
            'reported_by_user_id' => null,
            'queue_category' => self::categoryFor($wait),
            'estimated_wait_mins' => $wait,
            'source_type' => self::SOURCE,
            'observed_at' => now(),
        ]);
    }
}
