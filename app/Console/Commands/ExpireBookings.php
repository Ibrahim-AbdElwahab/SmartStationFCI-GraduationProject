<?php

namespace App\Console\Commands;

use App\Models\BookingToken;
use App\Services\QueueService;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

class ExpireBookings extends Command
{
    protected $signature = 'bookings:expire';
    protected $description = 'Mark overdue Pending/Confirmed bookings as Expired and release their queue slot';

    public function handle(QueueService $queue): int
    {
        $count = 0;

        BookingToken::whereIn('status', ['Pending', 'Confirmed'])
            ->where('expires_at', '<', now())
            ->orderBy('expires_at')
            ->chunkById(100, function ($bookings) use ($queue, &$count) {
                foreach ($bookings as $booking) {
                    DB::transaction(function () use ($booking, $queue) {
                        $booking->update(['status' => 'Expired']);
                        $queue->adjust((string) $booking->station_id, -config('smartstation.minutes_per_booking'));
                    });
                    $count++;
                }
            }, 'booking_id');

        $this->info("Expired {$count} booking(s).");

        return self::SUCCESS;
    }
}
