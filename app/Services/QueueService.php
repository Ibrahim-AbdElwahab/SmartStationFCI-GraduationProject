<?php

namespace App\Services;

use App\Models\QueueStatus;

class QueueService
{
    public const SOURCE = 'booking_system';

    /**
     * Map an estimated wait (minutes) to a queue category.
     * Categories: Empty, Low, Medium, Crowded (Unknown is only set manually).
     */
    public static function categoryFor(int $waitMins): string
    {
        return match (true) {
            $waitMins <= 0  => 'Empty',
            $waitMins <= 7  => 'Low',
            $waitMins <= 15 => 'Medium',
            default         => 'Crowded',
        };
    }

    /**
     * Append a new queue snapshot derived from the latest one plus/minus $deltaMins.
     */
    public function adjust(string $stationId, int $deltaMins): QueueStatus
    {
        $latest = QueueStatus::where('station_id', $stationId)
            ->orderByDesc('observed_at')
            ->first();

        $newWait = max(0, (int) ($latest->estimated_wait_mins ?? 0) + $deltaMins);

        return QueueStatus::create([
            'station_id'          => $stationId,
            'reported_by_user_id' => null,
            'queue_category'      => self::categoryFor($newWait),
            'estimated_wait_mins' => $newWait,
            'source_type'         => self::SOURCE,
            'observed_at'         => now(),
        ]);
    }
}
