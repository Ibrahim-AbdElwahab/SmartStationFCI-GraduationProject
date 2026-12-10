<?php

namespace Tests\Feature;

use App\Models\BookingToken;
use App\Models\ChargerPump;
use App\Models\QueueStatus;
use App\Models\Station;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class BookingRulesTest extends TestCase
{
    use RefreshDatabase;

    private User $driver;
    private User $operator;
    private User $admin;
    private Station $station;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();

        $this->driver = User::where('email', 'driver@smartstation.eg')->first();
        $this->operator = User::where('email', 'operator@smartstation.eg')->first();
        $this->admin = User::where('email', 'admin@smartstation.eg')->first();
        $this->station = Station::where('name', 'Zagazig University EV Fast Hub')->first();
    }

    private function extraDriver(string $email): User
    {
        return User::create([
            'full_name' => 'Extra ' . $email,
            'email'     => $email,
            'password'  => 'password123',
            'role'      => 'Driver',
        ]);
    }

    public function test_cannot_book_at_unverified_station(): void
    {
        $pending = Station::where('verification_status', 'Pending')->first();
        $pending->update(['supports_booking' => true]);

        $this->actingAs($this->driver)->postJson('/api/v1/bookings', [
            'station_id'   => $pending->station_id,
            'booking_mode' => 'queue_token',
        ])->assertStatus(422);
    }

    public function test_cannot_book_station_without_booking_support(): void
    {
        $this->station->update(['supports_booking' => false]);

        $this->actingAs($this->driver)->postJson('/api/v1/bookings', [
            'station_id'   => $this->station->station_id,
            'booking_mode' => 'queue_token',
        ])->assertStatus(422);
    }

    public function test_driver_cannot_hold_two_active_bookings_at_same_station(): void
    {
        $payload = ['station_id' => $this->station->station_id, 'booking_mode' => 'queue_token'];

        $this->actingAs($this->driver)->postJson('/api/v1/bookings', $payload)->assertStatus(201);
        $this->actingAs($this->driver)->postJson('/api/v1/bookings', $payload)->assertStatus(409);
    }

    public function test_queue_token_is_rejected_when_station_queue_is_full(): void
    {
        $this->station->update(['queue_capacity' => 1]);
        $payload = ['station_id' => $this->station->station_id, 'booking_mode' => 'queue_token'];

        $this->actingAs($this->driver)->postJson('/api/v1/bookings', $payload)->assertStatus(201);
        $this->actingAs($this->extraDriver('second@smartstation.eg'))
            ->postJson('/api/v1/bookings', $payload)
            ->assertStatus(409);
    }

    public function test_scheduled_slot_overlap_on_same_unit_is_rejected(): void
    {
        $unit = ChargerPump::where('station_id', $this->station->station_id)->first();
        $start = now()->addHours(2);

        $payload = fn(string $from, string $to) => [
            'station_id'    => $this->station->station_id,
            'unit_id'       => $unit->unit_id,
            'booking_mode'  => 'scheduled_slot',
            'slot_start_at' => $from,
            'slot_end_at'   => $to,
        ];

        $this->actingAs($this->driver)
            ->postJson('/api/v1/bookings', $payload($start->toIso8601String(), $start->copy()->addHour()->toIso8601String()))
            ->assertStatus(201);

        // overlaps by 30 minutes
        $this->actingAs($this->extraDriver('overlap@smartstation.eg'))
            ->postJson('/api/v1/bookings', $payload(
                $start->copy()->addMinutes(30)->toIso8601String(),
                $start->copy()->addMinutes(90)->toIso8601String()
            ))
            ->assertStatus(409);

        // back-to-back slot is fine
        $this->actingAs($this->extraDriver('after@smartstation.eg'))
            ->postJson('/api/v1/bookings', $payload(
                $start->copy()->addHour()->toIso8601String(),
                $start->copy()->addHours(2)->toIso8601String()
            ))
            ->assertStatus(201);
    }

    public function test_driver_cannot_cancel_someone_elses_booking(): void
    {
        $booking = $this->actingAs($this->driver)->postJson('/api/v1/bookings', [
            'station_id'   => $this->station->station_id,
            'booking_mode' => 'queue_token',
        ])->json('data.booking_id');

        $this->actingAs($this->extraDriver('thief@smartstation.eg'))
            ->patchJson("/api/v1/bookings/{$booking}/cancel")
            ->assertStatus(404);
    }

    public function test_admin_role_cannot_create_driver_bookings(): void
    {
        $this->actingAs($this->admin)->postJson('/api/v1/bookings', [
            'station_id'   => $this->station->station_id,
            'booking_mode' => 'queue_token',
        ])->assertStatus(403);
    }

    public function test_finished_booking_cannot_change_status_again(): void
    {
        $booking = $this->actingAs($this->driver)->postJson('/api/v1/bookings', [
            'station_id'   => $this->station->station_id,
            'booking_mode' => 'queue_token',
        ])->json('data.booking_id');

        $this->actingAs($this->operator)->patchJson("/api/v1/bookings/{$booking}/status", ['status' => 'Checked_In'])->assertStatus(200);
        $this->actingAs($this->operator)->patchJson("/api/v1/bookings/{$booking}/status", ['status' => 'No_Show'])->assertStatus(422);
    }

    public function test_booking_and_cancelling_adjusts_estimated_wait(): void
    {
        $step = config('smartstation.minutes_per_booking');
        $wait = fn() => QueueStatus::where('station_id', $this->station->station_id)
            ->orderByDesc('observed_at')->first()->estimated_wait_mins;

        $this->assertSame(0, $wait());

        $booking = $this->actingAs($this->driver)->postJson('/api/v1/bookings', [
            'station_id'   => $this->station->station_id,
            'booking_mode' => 'queue_token',
        ])->json('data.booking_id');
        $this->assertSame($step, $wait());

        $this->actingAs($this->driver)->patchJson("/api/v1/bookings/{$booking}/cancel")->assertStatus(200);
        $this->assertSame(0, $wait());
    }

    public function test_expire_command_marks_overdue_bookings_and_releases_the_queue(): void
    {
        $id = $this->actingAs($this->driver)->postJson('/api/v1/bookings', [
            'station_id'   => $this->station->station_id,
            'booking_mode' => 'queue_token',
        ])->json('data.booking_id');

        BookingToken::where('booking_id', $id)->update(['expires_at' => now()->subMinute()]);

        $this->artisan('bookings:expire')->assertExitCode(0);

        $this->assertSame('Expired', BookingToken::find($id)->status);
        $this->assertSame(
            0,
            QueueStatus::where('station_id', $this->station->station_id)->orderByDesc('observed_at')->first()->estimated_wait_mins
        );
    }
}
