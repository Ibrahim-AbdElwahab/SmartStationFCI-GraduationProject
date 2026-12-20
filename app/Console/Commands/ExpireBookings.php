<?php

namespace App\Console\Commands;

use App\Models\BookingToken;
use App\Services\QueueService;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

class ExpireBookings extends Command
{
    protected $signature = 'bookings:expire';

    protected $description = 'Mark overdue Pending/Confirmed queue tokens as Expired and release their place in the queue';

    public function handle(QueueService $queue): int
    {
        $count = 0;

        BookingToken::whereIn('status', QueueService::ACTIVE_STATUSES)
            ->where('expires_at', '<', now())
            ->orderBy('expires_at')
            ->chunkById(100, function ($bookings) use ($queue, &$count) {
                foreach ($bookings as $candidate) {
                    DB::transaction(function () use ($candidate, $queue, &$count) {
                        // re-read with a lock: the driver may have cancelled / been checked-in meanwhile
                        $booking = BookingToken::where('booking_id', $candidate->booking_id)->lockForUpdate()->first();

                        if ($booking && in_array($booking->status, QueueService::ACTIVE_STATUSES, true)) {
                            $booking->update(['status' => 'Expired']);
                            $queue->refresh((string) $booking->station_id);
                            $count++;
                        }
                    });
                }
            }, 'booking_id');

        $this->info("Expired {$count} booking(s).");

        return self::SUCCESS;
    }
}
