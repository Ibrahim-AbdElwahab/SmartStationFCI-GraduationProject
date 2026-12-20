<?php

namespace Tests\Feature;

use App\Models\BookingToken;
use App\Models\ChargerPump;
use App\Models\QueueStatus;
use App\Models\Station;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Electronic Queue Token rules (no scheduled slots, no specific-unit reservation).
 */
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
            'full_name' => 'Extra '.$email,
            'email' => $email,
            'password' => 'password123',
            'role' => 'Driver',
        ])->fresh(); // reload DB defaults (account_status = Active)
    }

    private function take(User $user, ?string $stationId = null)
    {
        return $this->actingAs($user)->postJson('/api/v1/bookings', [
            'station_id' => $stationId ?? $this->station->station_id,
            'booking_mode' => 'queue_token',
        ]);
    }

    private function latestWait(): int
    {
        return QueueStatus::where('station_id', $this->station->station_id)
            ->orderByDesc('observed_at')->first()->estimated_wait_mins;
    }

    public function test_token_is_issued_with_code_and_expiry(): void
    {
        $res = $this->take($this->driver)->assertStatus(201);

        $this->assertSame('queue_token', $res->json('data.booking_mode'));
        $this->assertSame('Confirmed', $res->json('data.status'));
        $this->assertMatchesRegularExpression('/^SS-[A-Z0-9]{6}$/', $res->json('data.token_code'));
        $this->assertNotNull($res->json('data.expires_at'));
    }

    public function test_booking_mode_is_optional_and_defaults_to_queue_token(): void
    {
        $this->actingAs($this->driver)
            ->postJson('/api/v1/bookings', ['station_id' => $this->station->station_id])
            ->assertStatus(201)
            ->assertJsonPath('data.booking_mode', 'queue_token');
    }

    public function test_scheduled_slots_are_not_supported(): void
    {
        $this->actingAs($this->driver)->postJson('/api/v1/bookings', [
            'station_id' => $this->station->station_id,
            'booking_mode' => 'scheduled_slot',
            'slot_start_at' => now()->addHours(2)->toIso8601String(),
            'slot_end_at' => now()->addHours(3)->toIso8601String(),
        ])->assertStatus(422)->assertJsonValidationErrors('booking_mode');
    }

    public function test_a_specific_unit_cannot_be_reserved(): void
    {
        $unit = ChargerPump::where('station_id', $this->station->station_id)->first();

        $res = $this->actingAs($this->driver)->postJson('/api/v1/bookings', [
            'station_id' => $this->station->station_id,
            'unit_id' => $unit->unit_id,
        ])->assertStatus(201);

        // the unit is ignored: the token carries no unit information
        $this->assertArrayNotHasKey('unit_id', $res->json('data'));
    }

    public function test_cannot_take_token_at_unverified_station(): void
    {
        $pending = Station::where('verification_status', 'Pending')->first();
        $pending->update(['supports_booking' => true]);

        $this->take($this->driver, $pending->station_id)->assertStatus(422);
    }

    public function test_cannot_take_token_at_station_without_queue_support(): void
    {
        $this->station->update(['supports_booking' => false]);

        $this->take($this->driver)->assertStatus(422);
    }

    public function test_cannot_take_token_when_every_unit_is_out_of_service(): void
    {
        ChargerPump::where('station_id', $this->station->station_id)->update(['availability_status' => 'Unavailable']);

        $this->take($this->driver)->assertStatus(422);
    }

    public function test_driver_cannot_hold_two_active_tokens_at_same_station(): void
    {
        $this->take($this->driver)->assertStatus(201);
        $this->take($this->driver)->assertStatus(409);
    }

    public function test_token_is_rejected_when_station_queue_is_full(): void
    {
        $this->station->update(['queue_capacity' => 1]);

        $this->take($this->driver)->assertStatus(201);
        $this->take($this->extraDriver('second@smartstation.eg'))->assertStatus(409);
    }

    public function test_driver_can_retake_a_token_after_cancelling(): void
    {
        $id = $this->take($this->driver)->json('data.booking_id');
        $this->actingAs($this->driver)->patchJson("/api/v1/bookings/{$id}/cancel")->assertStatus(200);

        $this->take($this->driver)->assertStatus(201);
    }

    public function test_driver_cannot_cancel_someone_elses_token(): void
    {
        $id = $this->take($this->driver)->json('data.booking_id');

        $this->actingAs($this->extraDriver('thief@smartstation.eg'))
            ->patchJson("/api/v1/bookings/{$id}/cancel")
            ->assertStatus(404);

        $this->assertSame('Confirmed', BookingToken::find($id)->status);
    }

    public function test_admin_role_cannot_take_driver_tokens(): void
    {
        $this->take($this->admin)->assertStatus(403);
    }

    public function test_finished_token_cannot_change_status_again(): void
    {
        $id = $this->take($this->driver)->json('data.booking_id');

        $this->actingAs($this->operator)->patchJson("/api/v1/bookings/{$id}/status", ['status' => 'Checked_In'])->assertStatus(200);
        $this->actingAs($this->operator)->patchJson("/api/v1/bookings/{$id}/status", ['status' => 'No_Show'])->assertStatus(422);
        $this->actingAs($this->driver)->patchJson("/api/v1/bookings/{$id}/cancel")->assertStatus(422);
    }

    public function test_operator_cannot_update_a_token_of_another_operators_station(): void
    {
        $other = User::create([
            'full_name' => 'Other Operator',
            'email' => 'other.op@smartstation.eg',
            'password' => 'password123',
            'role' => 'Station_Operator',
        ])->fresh();

        $id = $this->take($this->driver)->json('data.booking_id');

        $this->actingAs($other)->patchJson("/api/v1/bookings/{$id}/status", ['status' => 'Checked_In'])->assertStatus(403);
        $this->actingAs($other)->getJson("/api/v1/operator/stations/{$this->station->station_id}/bookings")->assertStatus(403);
    }

    public function test_estimated_wait_grows_with_tickets_and_shrinks_when_released(): void
    {
        $service = config('smartstation.avg_service_minutes');
        $this->assertSame(0, $this->latestWait());

        // the seeded station has ONE usable unit -> each extra ticket adds one service time
        $first = $this->take($this->driver)->json('data.booking_id');
        $this->assertSame($service, $this->latestWait());

        $this->take($this->extraDriver('d2@smartstation.eg'))->assertStatus(201);
        $this->assertSame(2 * $service, $this->latestWait());

        $this->actingAs($this->driver)->patchJson("/api/v1/bookings/{$first}/cancel")->assertStatus(200);
        $this->assertSame($service, $this->latestWait());
    }

    public function test_more_units_divide_the_estimated_wait(): void
    {
        ChargerPump::create([
            'station_id' => $this->station->station_id,
            'unit_category' => 'EV_Charger',
            'connector_or_nozzle_type' => 'Type2',
            'power_kw_or_pressure_bar' => 22,
            'availability_status' => 'Available',
        ]);

        $this->take($this->driver);
        $this->take($this->extraDriver('d2@smartstation.eg'));

        // 2 tickets / 2 units = 1 service round
        $this->assertSame(config('smartstation.avg_service_minutes'), $this->latestWait());
    }

    public function test_recent_manual_operator_report_is_a_lower_bound(): void
    {
        $this->actingAs($this->operator)->postJson("/api/v1/stations/{$this->station->station_id}/queue-status", [
            'queue_category' => 'Crowded',
            'estimated_wait_mins' => 40,
        ])->assertStatus(201);

        $this->take($this->driver);

        $this->assertSame(40, $this->latestWait());
    }

    public function test_latest_queue_status_is_ordered_even_within_the_same_second(): void
    {
        $this->take($this->driver);
        $id = $this->take($this->extraDriver('d2@smartstation.eg'))->json('data.booking_id');
        $this->actingAs($this->operator)->patchJson("/api/v1/bookings/{$id}/status", ['status' => 'Checked_In']);

        $latest = $this->getJson("/api/v1/stations/{$this->station->station_id}")->json('data.latest_queue_status');
        $this->assertSame(config('smartstation.avg_service_minutes'), $latest['estimated_wait_mins']);
    }

    public function test_expire_command_releases_overdue_tokens_only(): void
    {
        $overdue = $this->take($this->driver)->json('data.booking_id');
        $fresh = $this->take($this->extraDriver('d2@smartstation.eg'))->json('data.booking_id');

        BookingToken::where('booking_id', $overdue)->update(['expires_at' => now()->subMinute()]);

        $this->artisan('bookings:expire')->expectsOutput('Expired 1 booking(s).')->assertExitCode(0);

        $this->assertSame('Expired', BookingToken::find($overdue)->status);
        $this->assertSame('Confirmed', BookingToken::find($fresh)->status);
        $this->assertSame(config('smartstation.avg_service_minutes'), $this->latestWait());
    }

    public function test_expire_command_does_not_touch_finished_tokens(): void
    {
        $id = $this->take($this->driver)->json('data.booking_id');
        $this->actingAs($this->driver)->patchJson("/api/v1/bookings/{$id}/cancel");
        BookingToken::where('booking_id', $id)->update(['expires_at' => now()->subMinute()]);

        $this->artisan('bookings:expire')->expectsOutput('Expired 0 booking(s).')->assertExitCode(0);
        $this->assertSame('Cancelled', BookingToken::find($id)->status);
    }
}
